<?php
// submit_appointment.php
// Receives appointment data from website/Flutter, saves it, and sends email verification.

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Accept');

// Use Malaysia local time for date/time validation and token expiry.
date_default_timezone_set('Asia/Kuala_Lumpur');

require_once 'includes/service_catalog.php';
require_once 'includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    echo json_encode(['success' => true, 'message' => 'CORS preflight OK']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Only POST requests are allowed.']);
    exit;
}

$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);
if (!is_array($data)) $data = $_POST;
if (!verifyCsrf($data['csrf_token'] ?? null)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid security token. Reload the booking page and try again.']);
    exit;
}

$name    = trim($data['name'] ?? '');
$email   = trim($data['email'] ?? '');
$contact = trim($data['contact'] ?? '');
$date    = trim($data['date'] ?? '');
$time    = trim($data['time'] ?? '');
$service = trim($data['service'] ?? '');
$message = trim($data['message'] ?? '');

function failJson($message, $code = 400) {
    http_response_code($code);
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}

// Validate the chosen service against the shared catalog and freeze the
// minimum price / eligible points at booking time.
$serviceKey = ss15NormalizeServiceKey($service);
if ($serviceKey === '') {
    failJson('Please select a valid service.');
}
$service = $serviceKey;
$serviceDuration = ss15ServiceDuration($service);
$serviceMinPrice = ss15ServiceMinimumPrice($service);
$loyaltyPointsEligible = ss15PointsForService($service);

// Name: alphabets and spaces only.
if ($name === '' || !preg_match('/^[A-Za-z ]{2,100}$/', $name)) {
    failJson('Name must contain alphabets and spaces only.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    failJson('Invalid email address format.');
}

// Check email domain has MX or A record. This cannot prove mailbox exists, but it proves the domain can receive mail.
$emailDomain = substr(strrchr($email, '@'), 1);
if (!$emailDomain || (!checkdnsrr($emailDomain, 'MX') && !checkdnsrr($emailDomain, 'A'))) {
    failJson('Email domain does not appear to exist or receive email.');
}

// Malaysia phone format validation. Real existence requires OTP/telco API, not possible locally.
$cleanContact = preg_replace('/[\s\-]/', '', $contact);
if (!preg_match('/^(\+?60|0)1[0-9]{7,9}$/', $cleanContact)) {
    failJson('Please enter a valid Malaysian phone number format.');
}

if ($date === '' || $time === '' || $service === '') {
    failJson('Please select appointment date, service, and time.');
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    failJson('Invalid appointment date format.');
}

if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $time)) {
    failJson('Invalid appointment time format.');
}

$today = date('Y-m-d');

if ($date < $today) {
    failJson('Appointment date cannot be in the past.');
}

$timeForCheck = strlen($time) === 5 ? $time . ':00' : $time;
[$hour, $minute] = array_map('intval', explode(':', substr($timeForCheck, 0, 5)));

// Buffer rule: last start = closing (20:00) minus service duration.
$closingTime = strtotime('20:00');
$latestStart = $closingTime - ($serviceDuration * 60);
$latestStartStr = date('H:i:s', $latestStart);
$openingTimeStr = '11:00:00';

$selectedTimeStr = substr($timeForCheck, 0, 8);
if ($selectedTimeStr < $openingTimeStr || $selectedTimeStr > $latestStartStr) {
    failJson('Appointment time must be within opening hours. Last available start is ' . date('H:i', $latestStart) . ' for a ' . $serviceDuration . '-minute service (salon closes 8:00 PM).');
}

if ($date === $today) {
    $selectedDateTime = strtotime($date . ' ' . $timeForCheck);
    $currentDateTime = time();

    if ($selectedDateTime <= $currentDateTime) {
        failJson('Appointment time cannot be in the past.');
    }
}

try {
    require 'includes/db_connect.php';
    require 'includes/send_email.php';
    // Serialize exact-slot bookings with reward bookings and approved reschedules.
    $slotLock = 'ss15_slot_' . $date . '_' . str_replace(':', '', substr($timeForCheck, 0, 5));
    $lockStmt = $conn->prepare('SELECT GET_LOCK(?, 5) AS acquired');
    $lockStmt->bind_param('s', $slotLock); $lockStmt->execute();
    $gotLock = (int)($lockStmt->get_result()->fetch_assoc()['acquired'] ?? 0); $lockStmt->close();
    if (!$gotLock) failJson('Could not reserve the slot. Please try again.');

    // Prevent double booking for the same date/time slot.
    $stmt = $conn->prepare("SELECT appointment_id FROM appointments WHERE appointment_date = ? AND appointment_time = ? AND status <> 'Cancelled' LIMIT 1");
    if (!$stmt) throw new Exception('Prepare failed for availability check: ' . $conn->error);
    $stmt->bind_param('ss', $date, $timeForCheck);
    $stmt->execute();
    $existingBooking = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($existingBooking) {
        failJson('This time slot is already booked. Please choose another available slot.');
    }

    $conn->begin_transaction();

    // Insert or update customer by email.
    $stmt = $conn->prepare("INSERT INTO customers (customer_name, email, contact, email_verified, email_verified_at)
                            VALUES (?, ?, ?, 0, NULL)
                            ON DUPLICATE KEY UPDATE customer_name = VALUES(customer_name), contact = VALUES(contact)");
    $stmt->bind_param('sss', $name, $email, $cleanContact);
    if (!$stmt->execute()) throw new Exception('Customer save failed: ' . $stmt->error);
    $stmt->close();

    $stmt = $conn->prepare("SELECT customer_id FROM customers WHERE email = ? LIMIT 1");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $customer = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$customer) throw new Exception('Customer lookup failed.');
    $customerId = (int)$customer['customer_id'];

    // Save appointment as pending email verification first. The service's
    // minimum price and eligible points are stored now so later price edits
    // cannot change what this booking can earn.
    $status = 'Pending Email Verification';
    $stmt = $conn->prepare("INSERT INTO appointments (customer_id, service_type, service_price_min, loyalty_points_eligible, appointment_date, appointment_time, message, status)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param('isdissss', $customerId, $service, $serviceMinPrice, $loyaltyPointsEligible, $date, $timeForCheck, $message, $status);
    if (!$stmt->execute()) throw new Exception('Appointment save failed: ' . $stmt->error);
    $appointmentId = $stmt->insert_id;
    $stmt->close();

    // Create a 24-hour verification token.
    $token = bin2hex(random_bytes(32));
    $expiresAt = date('Y-m-d H:i:s', time() + (24 * 60 * 60));
    $stmt = $conn->prepare("INSERT INTO email_verification_tokens (customer_id, appointment_id, token, expires_at)
                            VALUES (?, ?, ?, ?)");
    $stmt->bind_param('iiss', $customerId, $appointmentId, $token, $expiresAt);
    if (!$stmt->execute()) throw new Exception('Verification token save failed: ' . $stmt->error);
    $stmt->close();

    $conn->commit();
    $lockStmt = $conn->prepare('SELECT RELEASE_LOCK(?)'); $lockStmt->bind_param('s', $slotLock); $lockStmt->execute(); $lockStmt->close();

    // Email failure must not remove/suppress the saved appointment.
    $emailResult = sendVerificationEmail($conn, $customerId, $appointmentId, $name, $email, $token, $date, $time);

    echo json_encode([
        'success' => true,
        'message' => $emailResult['success']
            ? 'Appointment saved. Please check your email to verify your booking request.'
            : 'Appointment saved, but verification email failed to send. Admin can check email logs.',
        'appointment_id' => $appointmentId,
        'service' => $service,
        'minimum_price_rm' => $serviceMinPrice,
        'points_eligible' => $loyaltyPointsEligible,
        'email_sent' => $emailResult['success'],
        'email_error' => $emailResult['error']
    ]);

    $conn->close();
} catch (Exception $e) {
    if (isset($conn) && $conn instanceof mysqli) {
        $conn->rollback();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>