<?php
$pageTitle = 'Verify Email | SS15 Hair Salon';
$currentPage = '';
date_default_timezone_set('Asia/Kuala_Lumpur');
require_once 'includes/customer_auth.php';
include 'includes/header.php';
require 'includes/db_connect.php';
require 'includes/send_email.php';

$token = trim($_GET['token'] ?? '');
$title = 'Verification Failed';
$message = 'Invalid verification link.';
$success = false;

if ($token !== '') {
    $stmt = $conn->prepare("SELECT t.*, c.customer_name, c.email, a.appointment_date, a.appointment_time, a.status
                            FROM email_verification_tokens t
                            JOIN customers c ON t.customer_id = c.customer_id
                            JOIN appointments a ON t.appointment_id = a.appointment_id
                            WHERE t.token = ?
                            LIMIT 1");
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        $message = 'This verification link is invalid.';
    } elseif (!empty($row['used_at'])) {
        $title = 'Email Already Verified';
        $message = 'This email verification link has already been used. Your booking is already in the system.';
        $success = true;
    } elseif (strtotime($row['expires_at']) < time()) {
        $message = 'This verification link has expired. Please submit a new appointment booking request.';
    } else {
        $conn->begin_transaction();
        try {
            $customerId = (int)$row['customer_id'];
            $appointmentId = (int)$row['appointment_id'];

            $stmt = $conn->prepare("UPDATE customers SET email_verified = 1, email_verified_at = NOW() WHERE customer_id = ?");
            $stmt->bind_param('i', $customerId);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare("UPDATE email_verification_tokens SET used_at = NOW() WHERE token_id = ?");
            $tokenId = (int)$row['token_id'];
            $stmt->bind_param('i', $tokenId);
            $stmt->execute();
            $stmt->close();

            if ($row['status'] === 'Pending Email Verification') {
                $newStatus = 'Pending';
                $stmt = $conn->prepare("UPDATE appointments SET status = ? WHERE appointment_id = ?");
                $stmt->bind_param('si', $newStatus, $appointmentId);
                $stmt->execute();
                $stmt->close();
            }

            $conn->commit();

            sendBookingReceivedEmail(
                $conn,
                $customerId,
                $appointmentId,
                $row['customer_name'],
                $row['email'],
                $row['appointment_date'],
                substr($row['appointment_time'], 0, 5)
            );

            $title = 'Email Verified Successfully';
            $message = 'Thank you. Your email has been verified and your appointment request has been received. Your booking is now pending admin confirmation.';
            $success = true;
        } catch (Exception $e) {
            $conn->rollback();
            $message = 'Verification failed: ' . $e->getMessage();
        }
    }
}
?>

<div class="page active" id="page-verify-email">
  <div class="page-hero">
    <div class="page-hero-overlay"></div>
    <div class="page-hero-content">
      <p>Email Verification</p>
      <h1><?php echo $success ? 'Verified' : 'Verification'; ?> <em>Status</em></h1>
    </div>
  </div>

  <section style="padding:90px 32px;background:var(--dark);">
    <div style="max-width:760px;margin:0 auto;background:var(--dark2);border:1px solid rgba(201,169,110,.2);padding:42px;text-align:center;">
      <p style="font-size:3rem;margin-bottom:18px;color:<?php echo $success ? '#9ce0a7' : '#ff9d9d'; ?>;">
        <?php echo $success ? '✓' : '✕'; ?>
      </p>
      <h2 class="section-title"><?php echo htmlspecialchars($title); ?></h2>
      <p class="section-body" style="margin-bottom:34px;"><?php echo htmlspecialchars($message); ?></p>
      <a class="btn btn-solid" href="index.php">Back to Website</a>
    </div>
  </section>

  <footer>
    <div class="footer-logo">SS15 <span>Hair Salon</span></div>
    <div class="footer-copy">© 2025 SS15 Hair Salon · All rights reserved</div>
  </footer>
</div>

<?php
$conn->close();
include 'includes/footer.php';
?>