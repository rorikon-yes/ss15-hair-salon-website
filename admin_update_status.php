<?php
require 'includes/db_connect.php';
require 'includes/auth.php';
require_once 'includes/service_catalog.php';
requireAdminLogin();
require 'includes/send_email.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin_dashboard.php?error=' . urlencode('Invalid request.'));
    exit;
}

// Verify CSRF token
if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
    header('Location: admin_dashboard.php?error=' . urlencode('Invalid security token. Please reload and try again.'));
    exit;
}

$appointmentId = intval($_POST['appointment_id'] ?? 0);
$status = trim($_POST['status'] ?? '');
$allowedStatuses = ['Pending Email Verification', 'Pending', 'Confirmed', 'Completed', 'Cancelled'];

if ($appointmentId <= 0 || !in_array($status, $allowedStatuses, true)) {
    header('Location: admin_dashboard.php?error=' . urlencode('Invalid appointment or status.'));
    exit;
}

$appointment = null;
$oldStatus = '';
$pointsAwarded = 0;
$pointsRevoked = 0;
$adminId = (int)($_SESSION['admin_id'] ?? 0);

$conn->begin_transaction();

try {
    // Lock the appointment and customer rows while status and points change.
    $stmt = $conn->prepare("SELECT a.*, c.customer_id, c.customer_name, c.email
                            FROM appointments a
                            JOIN customers c ON a.customer_id = c.customer_id
                            WHERE a.appointment_id = ?
                            LIMIT 1 FOR UPDATE");
    if (!$stmt) throw new Exception('Prepare failed for appointment lookup: ' . $conn->error);
    $stmt->bind_param('i', $appointmentId);
    $stmt->execute();
    $appointment = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$appointment) {
        throw new Exception('Appointment not found.');
    }

    $oldStatus = $appointment['status'];
    if ($oldStatus === 'Cancelled' && $status !== 'Cancelled' && !empty($appointment['reward_refunded'])) throw new Exception('A refunded reward booking cannot be reopened. Please make a new reward booking.');
    if ($status === 'Cancelled') ss15RefundRewardForCancellation($conn, $appointment);
    $awardedBefore = (int)($appointment['loyalty_points_awarded'] ?? 0);

    $stmt = $conn->prepare("UPDATE appointments SET status = ? WHERE appointment_id = ?");
    if (!$stmt) throw new Exception('Prepare failed for status update: ' . $conn->error);
    $stmt->bind_param('si', $status, $appointmentId);
    if (!$stmt->execute()) {
        $error = $stmt->error;
        $stmt->close();
        throw new Exception('Failed to update status: ' . $error);
    }
    $stmt->close();

    // Log status change history
    $stmt = $conn->prepare("INSERT INTO appointment_status_history (appointment_id, old_status, new_status, changed_by_admin_id) VALUES (?, ?, ?, ?)");
    if (!$stmt) throw new Exception('Prepare failed for status history: ' . $conn->error);
    $stmt->bind_param('issi', $appointmentId, $oldStatus, $status, $adminId);
    $stmt->execute();
    $stmt->close();

    // Log admin action
    $stmt = $conn->prepare("INSERT INTO admin_action_log (admin_id, action, target_type, target_id, details) VALUES (?, 'status_change', 'appointment', ?, ?)");
    $details = "Changed appointment #{$appointmentId} status from '{$oldStatus}' to '{$status}'";
    $stmt->bind_param('iis', $adminId, $appointmentId, $details);
    $stmt->execute();
    $stmt->close();

    // Award points when an appointment becomes Completed (or backfill an
    // appointment that was already Completed before this feature existed).
    if ($status === 'Completed' && $awardedBefore <= 0) {
        $result = ss15AwardLoyaltyPointsForAppointment($conn, $appointment, $adminId);
        $pointsAwarded = (int)($result['awarded'] ?? 0);
        if ($pointsAwarded > 0) {
            $verb = !empty($result['restored']) ? 'Restored' : 'Awarded';
            $action = !empty($result['restored']) ? 'loyalty_points_restore' : 'loyalty_points_award';
            $pointsDetails = "{$verb} {$pointsAwarded} loyalty points for completed appointment #{$appointmentId}"
                . " ({$result['service_label']}, " . ss15FormatRM($result['min_price']) . " minimum price)";
            $stmt = $conn->prepare("INSERT INTO admin_action_log (admin_id, action, target_type, target_id, details) VALUES (?, ?, 'appointment', ?, ?)");
            if (!$stmt) throw new Exception('Prepare failed for loyalty action log: ' . $conn->error);
            $stmt->bind_param('issi', $adminId, $action, $appointmentId, $pointsDetails);
            $stmt->execute();
            $stmt->close();
        }
    } elseif ($oldStatus === 'Completed' && $status !== 'Completed' && $awardedBefore > 0) {
        // Keep the balance correct if a completed appointment is reopened or cancelled.
        $result = ss15RevokeLoyaltyPointsForAppointment($conn, $appointment, $adminId);
        $pointsRevoked = (int)($result['revoked'] ?? 0);
        if ($pointsRevoked > 0) {
            $pointsDetails = "Reversed {$pointsRevoked} loyalty points because appointment #{$appointmentId} is no longer Completed";
            $stmt = $conn->prepare("INSERT INTO admin_action_log (admin_id, action, target_type, target_id, details) VALUES (?, 'loyalty_points_revoke', 'appointment', ?, ?)");
            if (!$stmt) throw new Exception('Prepare failed for loyalty action log: ' . $conn->error);
            $stmt->bind_param('iis', $adminId, $appointmentId, $pointsDetails);
            $stmt->execute();
            $stmt->close();
        }
    }

    $conn->commit();
} catch (Exception $e) {
    $conn->rollback();
    $conn->close();
    header('Location: admin_dashboard.php?error=' . urlencode('Status update failed: ' . $e->getMessage()));
    exit;
}

$emailNotice = '';

// Send emails only when status actually changes into Confirmed or Cancelled.
if ($oldStatus !== $status) {
    if ($status === 'Confirmed') {
        $result = sendAppointmentConfirmedEmail(
            $conn,
            (int)$appointment['customer_id'],
            $appointmentId,
            $appointment['customer_name'],
            $appointment['email'],
            $appointment['appointment_date'],
            substr($appointment['appointment_time'], 0, 5)
        );
        if (!$result['success']) $emailNotice = ' Status updated, but confirmation email failed. Check email logs.';
    }

    if ($status === 'Cancelled') {
        $result = sendAppointmentCancelledEmail(
            $conn,
            (int)$appointment['customer_id'],
            $appointmentId,
            $appointment['customer_name'],
            $appointment['email'],
            $appointment['appointment_date'],
            substr($appointment['appointment_time'], 0, 5)
        );
        if (!$result['success']) $emailNotice = ' Status updated, but cancellation email failed. Check email logs.';
    }
}

$conn->close();

$query = ['updated' => 1];
if ($emailNotice !== '') $query['email_notice'] = $emailNotice;
if ($pointsAwarded > 0) $query['points_awarded'] = $pointsAwarded;
if ($pointsRevoked > 0) $query['points_revoked'] = $pointsRevoked;
header('Location: admin_dashboard.php?' . http_build_query($query));
exit;
?>
