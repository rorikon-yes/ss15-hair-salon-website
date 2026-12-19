<?php
$pageTitle = 'Admin Login | SS15 Hair Salon';
$currentPage = 'admin';
require 'includes/db_connect.php';
require 'includes/auth.php';

if (isAdminLoggedIn()) {
    header('Location: admin_dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please reload the page and try again.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        // Rate limiting: block if 5+ failed attempts in last 15 minutes for this username
        $failWindow = date('Y-m-d H:i:s', time() - (15 * 60));
        $stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM admin_action_log WHERE action = 'failed_login' AND details LIKE ? AND created_at >= ?");
        $like = "%username: {$username}%";
        $stmt->bind_param('ss', $like, $failWindow);
        $stmt->execute();
        $failRow = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (($failRow['cnt'] ?? 0) >= 5) {
            $error = 'Too many failed login attempts. Please try again after 15 minutes.';
        } elseif ($username === '' || $password === '') {
            $error = 'Please enter username and password.';
        } else {
            $stmt = $conn->prepare("SELECT admin_id, username, password_hash FROM admin_users WHERE username = ? LIMIT 1");
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $admin = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($admin && password_verify($password, $admin['password_hash'])) {
                $adminId = (int)$admin['admin_id'];
                session_regenerate_id(true);
                $_SESSION['admin_id'] = $adminId;
                $_SESSION['admin_username'] = $admin['username'];

                // Log successful login
                $details = "Admin '{$username}' logged in.";
                $stmt = $conn->prepare("INSERT INTO admin_action_log (admin_id, action, target_type, target_id, details) VALUES (?, 'admin_login', 'admin', ?, ?)");
                $stmt->bind_param('iis', $adminId, $adminId, $details);
                $stmt->execute();
                $stmt->close();

                header('Location: admin_dashboard.php');
                exit;
            } else {
                // Log failed login
                $details = "Failed login attempt for username: {$username}";
                $stmt = $conn->prepare("INSERT INTO admin_action_log (admin_id, action, target_type, target_id, details) VALUES (NULL, 'failed_login', 'admin', NULL, ?)");
                $stmt->bind_param('s', $details);
                $stmt->execute();
                $stmt->close();

                $error = 'Invalid admin username or password.';
            }
        }
    }
}

include 'includes/header.php';
?>

<div class="page active" id="page-admin-login">
  <div class="page-hero">
    <div class="page-hero-overlay"></div>
    <div class="page-hero-content">
      <p>Admin Access</p>
      <h1>Admin <em>Login</em></h1>
    </div>
  </div>

  <section class="admin-section">
    <div style="max-width:520px;margin:0 auto;background:var(--dark2);border:1px solid rgba(201,169,110,.18);padding:38px;">
      <p class="section-label" style="text-align:center;">SS15 Hair Salon</p>
      <h2 class="section-title" style="text-align:center;">Login to <em>Dashboard</em></h2>

      <?php if ($error): ?>
        <div class="admin-alert error"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>

      <form method="POST" action="admin_login.php" class="appt-form">
        <?php echo csrfField(); ?>
        <div class="form-field" style="margin-bottom:28px;">
          <label>Username</label>
          <input type="text" name="username" required autocomplete="username">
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
        Default demo login: <b>admin</b> / <b>admin123</b><br>
        Change this password before real deployment.
      </p>
    </div>
  </section>

  <footer>
    <div class="footer-logo">SS15 <span>Hair Salon</span></div>
    <div class="footer-copy">© 2025 SS15 Hair Salon · Admin Login</div>
  </footer>
</div>

<?php
$conn->close();
include 'includes/footer.php';
?>