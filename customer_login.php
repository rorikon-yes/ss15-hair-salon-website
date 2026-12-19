<?php
$pageTitle = 'Customer Login | SS15 Hair Salon';
$currentPage = 'customer';
date_default_timezone_set('Asia/Kuala_Lumpur');
require 'includes/db_connect.php';
require 'includes/customer_auth.php';
require 'includes/auth.php';

if (isCustomerLoggedIn()) {
    header('Location: ' . (!empty($_SESSION['customer_must_change_password']) ? 'customer_change_password.php' : 'profile.php'));
    exit;
}

$error = '';
$redirectInput = $_POST['redirect'] ?? $_GET['redirect'] ?? '';
$redirect = is_string($redirectInput) ? trim($redirectInput) : '';
// Only allow local paths, never an external login redirect.
if ($redirect !== '' && (preg_match('/[\\\r\n]/', $redirect) || strpos($redirect, '//') === 0 || preg_match('/^[a-z][a-z0-9+.-]*:/i', $redirect))) $redirect = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please reload the page and try again.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '') {
            $error = 'Please enter email and password.';
        } else {
            $stmt = $conn->prepare("SELECT customer_id, customer_name, email, password_hash, password_version, must_change_password, temporary_password_expires_at FROM customers WHERE email = ? LIMIT 1");
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $customer = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($customer && $customer['password_hash'] && password_verify($password, $customer['password_hash'])) {
                if ((int)$customer['must_change_password'] === 1 && (empty($customer['temporary_password_expires_at']) || strtotime($customer['temporary_password_expires_at']) <= time())) {
                    $error = 'Your temporary password has expired. Please request a new password reset.';
                } else {
                session_regenerate_id(true);
                $_SESSION['customer_id'] = (int)$customer['customer_id'];
                $_SESSION['customer_email'] = $customer['email'];
                $_SESSION['customer_name'] = $customer['customer_name'];
                $_SESSION['customer_password_version'] = (int)$customer['password_version'];
                $_SESSION['customer_must_change_password'] = (int)$customer['must_change_password'];
                $goto = !empty($customer['must_change_password']) ? 'customer_change_password.php' : ($redirect !== '' ? $redirect : 'profile.php');
                header('Location: ' . $goto);
                exit;
                }
            } else {
                $error = 'Invalid email or password.';
            }
        }
    }
}

include 'includes/header.php';
?>

<div class="page active" id="page-customer-login">
  <div class="page-hero">
    <div class="page-hero-overlay"></div>
    <div class="page-hero-content">
      <p>Customer Access</p>
      <h1>Customer <em>Login</em></h1>
    </div>
  </div>

  <section class="admin-section">
    <div style="max-width:520px;margin:0 auto;background:var(--dark2);border:1px solid rgba(201,169,110,.18);padding:38px;">
      <p class="section-label" style="text-align:center;">SS15 Hair Salon</p>
      <h2 class="section-title" style="text-align:center;">Login to <em>Your Profile</em></h2>

      <?php if ($error): ?>
        <div class="admin-alert error"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>

      <form method="POST" action="customer_login.php" class="appt-form">
        <?php echo csrfField(); ?>
        <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirect); ?>">
        <div class="form-field" style="margin-bottom:28px;">
          <label>Email</label>
          <input type="email" name="email" required autocomplete="email">
        </div>
        <div class="form-field" style="margin-bottom:34px;">
          <label>Password</label>
          <input type="password" name="password" required autocomplete="current-password">
        </div>
        <div class="form-submit-wrap">
          <button class="form-submit" type="submit">Login</button>
        </div>
      </form>

      <p style="margin-top:28px;color:rgba(212,207,199,.6);font-size:.78rem;line-height:1.7;text-align:center;">
        <a href="forgot_password.php" style="color:var(--gold);text-decoration:underline;">Forgot password?</a><br>
        Don't have an account? <a href="customer_register.php" style="color:var(--gold);text-decoration:underline;">Register here</a><br>
        <a href="index.php" style="color:var(--gold);text-decoration:underline;">Back to Website</a>
      </p>
    </div>
  </section>

  <footer>
    <div class="footer-logo">SS15 <span>Hair Salon</span></div>
    <div class="footer-copy">© 2025 SS15 Hair Salon · Customer Login</div>
  </footer>
</div>

<?php
$conn->close();
include 'includes/footer.php';
?>