<?php
require 'includes/db_connect.php';
require 'includes/auth.php';
require_once 'includes/service_catalog.php';
requireAdminLogin();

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

if ($appointmentId <= 0) {
    header('Location: admin_dashboard.php?error=' . urlencode('Invalid appointment ID.'));
    exit;
}

$adminId = (int)($_SESSION['admin_id'] ?? 0);
$pointsRevoked = 0;

$conn->begin_transaction();

try {
    $stmt = $conn->prepare("SELECT *
                            FROM appointments WHERE appointment_id = ? LIMIT 1 FOR UPDATE");
    if (!$stmt) throw new Exception('Prepare failed for appointment lookup: ' . $conn->error);
    $stmt->bind_param('i', $appointmentId);
    $stmt->execute();
    $appointment = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$appointment) {
        throw new Exception('Appointment not found.');
    }

    if ((int)$appointment['reward_points'] > 0 && $appointment['status'] !== 'Cancelled') throw new Exception('Cancel the reward appointment first to refund its points before deleting.');
    if ($appointment['status'] === 'Cancelled') ss15RefundRewardForCancellation($conn, $appointment);
    // Reverse any points that were credited for this appointment.
    $result = ss15RevokeLoyaltyPointsForAppointment($conn, $appointment, $adminId);
    $pointsRevoked = (int)($result['revoked'] ?? 0);

    // Log admin action before deleting
    $stmt = $conn->prepare("INSERT INTO admin_action_log (admin_id, action, target_type, target_id, details) VALUES (?, 'delete_appointment', 'appointment', ?, ?)");
    $details = "Deleted appointment #{$appointmentId}";
    if ($pointsRevoked > 0) {
        $details .= " and reversed {$pointsRevoked} loyalty points";
    }
    $stmt->bind_param('iis', $adminId, $appointmentId, $details);
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare("DELETE FROM appointments WHERE appointment_id = ?");
    $stmt->bind_param('i', $appointmentId);
    if (!$stmt->execute()) {
        $error = $stmt->error;
        $stmt->close();
        throw new Exception('Failed to delete appointment: ' . $error);
    }
    $stmt->close();

    $conn->commit();
} catch (Exception $e) {
    $conn->rollback();
    $conn->close();
    header('Location: admin_dashboard.php?error=' . urlencode('Delete failed: ' . $e->getMessage()));
    exit;
}

$conn->close();

$query = ['deleted' => 1];
if ($pointsRevoked > 0) $query['points_revoked'] = $pointsRevoked;
header('Location: admin_dashboard.php?' . http_build_query($query));
exit;
?>
