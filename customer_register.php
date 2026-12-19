<?php
$pageTitle = 'Customer Register | SS15 Hair Salon';
$currentPage = 'customer';
require 'includes/db_connect.php';
require 'includes/customer_auth.php';
require 'includes/auth.php';

if (isCustomerLoggedIn()) {
    header('Location: profile.php');
    exit;
}

$error = '';
$success = '';
$face_shape = '';
$hair_type = '';

$faceShapes = ['oval' => 'Oval', 'square' => 'Square', 'diamond' => 'Diamond', 'round' => 'Round', 'heart' => 'Heart', 'oblong' => 'Oblong'];
$hairTypes = ['straight' => 'Straight', 'wavy' => 'Wavy', 'curly' => 'Curly', 'coily' => 'Coily', 'frizzy' => 'Frizzy'];

/**
 * Return a POST field as a string. This prevents array-shaped malicious
 * submissions from causing a TypeError when trim()/htmlspecialchars() runs.
 */
function customerRegisterPostString($key) {
    $value = $_POST[$key] ?? '';
    return is_string($value) ? $value : '';
}

/**
 * Accept either the canonical key ("diamond") or the visible label
 * ("Diamond"), case-insensitively, and always return the canonical key.
 * profile.php expects these lowercase keys for its recommendations.
 */
function customerRegisterNormalizeChoice($value, array $choices) {
    $value = trim((string)$value);
    if ($value === '') {
        return '';
    }

    $needle = strtolower($value);
    foreach ($choices as $key => $label) {
        if ($needle === strtolower((string)$key) || $needle === strtolower((string)$label)) {
            return (string)$key;
        }
    }

    // Leave unknown values unchanged so validation can reject them.
    return $value;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf(customerRegisterPostString('csrf_token'))) {
        $error = 'Invalid security token. Please reload the page and try again.';
    } else {
        $name = trim(customerRegisterPostString('customer_name'));
        $email = trim(customerRegisterPostString('email'));
        $contact = trim(customerRegisterPostString('contact'));
        $password = customerRegisterPostString('password');
        $face_shape = customerRegisterNormalizeChoice(customerRegisterPostString('face_shape'), $faceShapes);
        $height = trim(customerRegisterPostString('height'));
        $hair_type = customerRegisterNormalizeChoice(customerRegisterPostString('hair_type'), $hairTypes);

        if ($name === '' || $email === '' || $contact === '' || $password === '') {
            $error = 'Please fill in all required fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email address format.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters.';
        } elseif (!array_key_exists($face_shape, $faceShapes)) {
            $error = 'Please select a face shape.';
        } elseif ($height === '') {
            $error = 'Please enter your height.';
        } elseif (!array_key_exists($hair_type, $hairTypes)) {
            $error = 'Please select a hair type.';
        } else {
            // Check if email already exists
            $stmt = $conn->prepare("SELECT customer_id FROM customers WHERE email = ? LIMIT 1");
            $stmt->bind_param('s', $email);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $error = 'An account with this email already exists.';
            }
            $stmt->close();

            if ($error === '') {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $cleanContact = preg_replace('/[\s\-]/', '', $contact);
                $stmt = $conn->prepare("INSERT INTO customers (customer_name, email, contact, password_hash, face_shape, height, hair_type, email_verified, email_verified_at) VALUES (?, ?, ?, ?, ?, ?, ?, 0, NULL)");
                $stmt->bind_param('sssssss', $name, $email, $cleanContact, $passwordHash, $face_shape, $height, $hair_type);
                if ($stmt->execute()) {
                    $customerId = $stmt->insert_id;
                    session_regenerate_id(true);
                    $_SESSION['customer_id'] = (int)$customerId;
                    $_SESSION['customer_password_version'] = 0;
                    $_SESSION['customer_email'] = $email;
                    $_SESSION['customer_name'] = $name;
                    $stmt->close();
                    header('Location: profile.php?registered=1');
                    exit;
                } else {
                    $error = 'Registration failed. Please try again.';
                }
                $stmt->close();
            }
        }
    }
}

include 'includes/header.php';
?>

<div class="page active" id="page-customer-register">
  <div class="page-hero">
    <div class="page-hero-overlay"></div>
    <div class="page-hero-content">
      <p>Customer Access</p>
      <h1>Create <em>Account</em></h1>
    </div>
  </div>

  <section class="admin-section">
    <div style="max-width:600px;margin:0 auto;background:var(--dark2);border:1px solid rgba(201,169,110,.18);padding:38px;">
      <p class="section-label" style="text-align:center;">SS15 Hair Salon</p>
      <h2 class="section-title" style="text-align:center;">Join <em>SS15</em></h2>

      <?php if ($error): ?>
        <div class="admin-alert error"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>
      <?php if ($success): ?>
        <div class="admin-alert success"><?php echo htmlspecialchars($success); ?></div>
      <?php endif; ?>

      <form method="POST" action="customer_register.php" class="appt-form">
        <?php echo csrfField(); ?>
        <div class="form-field" style="margin-bottom:24px;">
          <label>*Full Name</label>
          <input type="text" name="customer_name" required value="<?php echo htmlspecialchars(customerRegisterPostString('customer_name'), ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <div class="form-field" style="margin-bottom:24px;">
          <label>*Email</label>
          <input type="email" name="email" required value="<?php echo htmlspecialchars(customerRegisterPostString('email'), ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <div class="form-field" style="margin-bottom:24px;">
          <label>*Contact (Malaysia)</label>
           <input type="tel" name="contact" required placeholder="01X-XXXX XXXX" value="<?php echo htmlspecialchars(customerRegisterPostString('contact'), ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <div class="form-field" style="margin-bottom:24px;">
          <label>*Password (min 6 chars)</label>
          <input type="password" name="password" required>
        </div>
        <div class="form-field" style="margin-bottom:24px;">
          <label>*Face Shape</label>
            <select name="face_shape" required>
              <option value="">Select face shape</option>
             <?php foreach ($faceShapes as $key => $label): ?>
                <option value="<?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($face_shape === $key) ? 'selected' : ''; ?>><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></option>
            <?php endforeach; ?>
           </select>
        </div>
        <div class="form-field" style="margin-bottom:24px;">
           <label>*Height</label>
           <input type="text" name="height" required placeholder="e.g. 165 cm" value="<?php echo htmlspecialchars(customerRegisterPostString('height'), ENT_QUOTES, 'UTF-8'); ?>">
         </div>
        <div class="form-field" style="margin-bottom:34px;">
          <label>*Hair Type</label>
          <select name="hair_type" required>
             <option value="">Select hair type</option>
             <?php foreach ($hairTypes as $key => $label): ?>
               <option value="<?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($hair_type === $key) ? 'selected' : ''; ?>><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-submit-wrap">
          <button class="form-submit" type="submit">Register</button>
        </div>
      </form>

      <p style="margin-top:28px;color:rgba(212,207,199,.6);font-size:.78rem;line-height:1.7;text-align:center;">
        Already have an account? <a href="customer_login.php" style="color:var(--gold);text-decoration:underline;">Login here</a><br>
        <a href="index.php" style="color:var(--gold);text-decoration:underline;">Back to Website</a>
      </p>
    </div>
  </section>

  <footer>
    <div class="footer-logo">SS15 <span>Hair Salon</span></div>
    <div class="footer-copy">© 2025 SS15 Hair Salon · Customer Register</div>
  </footer>
</div>

<?php
$conn->close();
include 'includes/footer.php';
?>