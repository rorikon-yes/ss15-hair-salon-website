<?php
// get_available_slots.php
// Returns available appointment time slots for a selected date.

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Accept');
date_default_timezone_set('Asia/Kuala_Lumpur');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    echo json_encode(['success' => true]);
    exit;
}

$date = is_string($_GET['date'] ?? null) ? trim($_GET['date']) : '';
$durationRaw = $_GET['duration'] ?? '30';
$duration = is_scalar($durationRaw) ? (int)$durationRaw : 0;

$parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
if (!$parsedDate || $parsedDate->format('Y-m-d') !== $date || $duration < 1 || $duration > 540) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid date format.']);
    exit;
}

$today = date('Y-m-d');
if ($date < $today) {
    echo json_encode(['success' => true, 'date' => $date, 'slots' => []]);
    exit;
}

require 'includes/db_connect.php';

$booked = [];
$stmt = $conn->prepare("SELECT appointment_time FROM appointments WHERE appointment_date = ? AND status <> 'Cancelled'");
if ($stmt) {
    $stmt->bind_param('s', $date);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $booked[] = substr($row['appointment_time'], 0, 5);
    }
    $stmt->close();
}

$slots = [];
$start = strtotime($date . ' 11:00:00');
// Buffer rule: last start = closing (20:00) minus service duration.
$closingTime = strtotime($date . ' 20:00:00');
$end = $closingTime - ($duration * 60);
$now = time();

$step = 30 * 60;
for ($t = $start; $t <= $end; $t += $step) {
    $slot = date('H:i', $t);
    if ($date === $today && $t <= $now) continue;
    if (in_array($slot, $booked, true)) continue;
    $slots[] = $slot;
}

$conn->close();

echo json_encode(['success' => true, 'date' => $date, 'slots' => $slots]);
?>
