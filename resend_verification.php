<?php
$pageTitle = 'Resend Verification | SS15 Hair Salon';
$currentPage = '';
date_default_timezone_set('Asia/Kuala_Lumpur');
require 'includes/db_connect.php';
require 'includes/send_email.php';
require_once 'includes/auth.php';

$error = '';
$success = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid security token. Please reload the page and try again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        try {
            $conn->begin_transaction();
            // Each pending appointment needs verification, even if the customer
            // verified a different booking previously.
            $stmt = $conn->prepare("SELECT c.customer_id, c.customer_name, c.email, a.appointment_id, a.appointment_date, a.appointment_time
                FROM customers c JOIN appointments a ON a.customer_id = c.customer_id
                WHERE c.email = ? AND a.status = 'Pending Email Verification'
                ORDER BY a.appointment_id DESC LIMIT 1 FOR UPDATE");
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$row) {
                $conn->rollback();
                $error = 'No pending appointment requiring verification was found for this email.';
            } else {
                $customerId = (int)$row['customer_id'];
                $appointmentId = (int)$row['appointment_id'];
                $token = bin2hex(random_bytes(32));
                $expiresAt = date('Y-m-d H:i:s', time() + 86400);
                // Old unused tokens become invalid; used tokens remain as history.
                $stmt = $conn->prepare('DELETE FROM email_verification_tokens WHERE appointment_id = ? AND used_at IS NULL');
                $stmt->bind_param('i', $appointmentId);
                if (!$stmt->execute()) throw new Exception('Could not retire previous links.');
                $stmt->close();
                $stmt = $conn->prepare('INSERT INTO email_verification_tokens (customer_id, appointment_id, token, expires_at) VALUES (?, ?, ?, ?)');
                $stmt->bind_param('iiss', $customerId, $appointmentId, $token, $expiresAt);
                if (!$stmt->execute()) throw new Exception('Could not create a verification link.');
                $stmt->close();
                $conn->commit();
                $result = sendVerificationEmail($conn, $customerId, $appointmentId, $row['customer_name'], $row['email'], $token, $row['appointment_date'], substr($row['appointment_time'], 0, 5));
                if ($result['success']) {
                    $success = 'A new verification email was sent. Please check your inbox.';
                    $email = '';
                } else {
                    $error = 'Could not send the verification email. Please try again or contact the salon.';
                }
            }
        } catch (Throwable $e) {
            $conn->rollback();
            error_log('Verification resend failed: ' . $e->getMessage());
            $error = 'Could not resend the verification email. Please try again later.';
        }
    }
}
include 'includes/header.php';
?>

<div class="page active" id="page-resend">
  <div class="page-hero">
    <div class="page-hero-overlay"></div>
    <div class="page-hero-content">
      <p>Email Verification</p>
      <h1>Resend <em>Verification</em></h1>
    </div>
  </div>

  <section style="padding:90px 32px;background:var(--dark);">
    <div style="max-width:520px;margin:0 auto;background:var(--dark2);border:1px solid rgba(201,169,110,.18);padding:38px;">
      <p class="section-label" style="text-align:center;">SS15 Hair Salon</p>
      <h2 class="section-title" style="text-align:center;">Resend <em>Email</em></h2>

      <?php if ($error): ?>
        <div class="admin-alert error"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>
      <?php if ($success): ?>
        <div class="admin-alert success"><?php echo htmlspecialchars($success); ?></div>
      <?php endif; ?>

      <form method="POST" action="resend_verification.php" class="appt-form">
        <?php echo csrfField(); ?>
        <div class="form-field" style="margin-bottom:34px;">
          <label>Email Address</label>
          <input type="email" name="email" required value="<?php echo htmlspecialchars($email); ?>">
        </div>
        <div class="form-submit-wrap">
          <button class="form-submit" type="submit">Resend Verification Email</button>
        </div>
      </form>

      <p style="margin-top:28px;color:rgba(212,207,199,.6);font-size:.78rem;line-height:1.7;text-align:center;">
        <a href="index.php" style="color:var(--gold);text-decoration:underline;">Back to Website</a>
      </p>
    </div>
  </section>

  <footer>
    <div class="footer-logo">SS15 <span>Hair Salon</span></div>
    <div class="footer-copy">© 2025 SS15 Hair Salon · Resend Verification</div>
  </footer>
</div>

<?php
$conn->close();
include 'includes/footer.php';
?>
