<?php
if (session_status() === PHP_SESSION_NONE) session_start();
function clearCustomerSession() {
    foreach (['customer_id','customer_email','customer_name','customer_password_version','customer_must_change_password','reward_booking'] as $key) unset($_SESSION[$key]);
}
function isCustomerLoggedIn() {
    return isset($_SESSION['customer_id'], $_SESSION['customer_email']);
}
function validateCustomerSession() {
    if (!isCustomerLoggedIn()) return false;
    // When a database connection is available, invalidate sessions issued
    // before a password reset/change. Other (e.g. admin) session data is kept.
    global $conn;
    if (isset($conn) && $conn instanceof mysqli) {
        $id=(int)$_SESSION['customer_id'];
        $stmt=$conn->prepare('SELECT password_version, must_change_password, temporary_password_expires_at FROM customers WHERE customer_id=?');
        if (!$stmt) { clearCustomerSession(); return false; }
        $stmt->bind_param('i',$id); $stmt->execute(); $row=$stmt->get_result()->fetch_assoc(); $stmt->close();
        if (!$row || !isset($_SESSION['customer_password_version']) || (int)$_SESSION['customer_password_version'] !== (int)$row['password_version']) { clearCustomerSession(); return false; }
        $_SESSION['customer_must_change_password']=(int)$row['must_change_password'];
        if (!empty($row['must_change_password'])) {
            $expiry=DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $row['temporary_password_expires_at'] ?? '', new DateTimeZone('Asia/Kuala_Lumpur'));
            if (!$expiry || $expiry->getTimestamp() <= time()) { clearCustomerSession(); return false; }
        }
    }
    return true;
}
function requireCustomerLogin($allowPasswordChange = false) {
    if (!validateCustomerSession()) {
        header('Location: customer_login.php?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? '')); exit;
    }
    if (!$allowPasswordChange && !empty($_SESSION['customer_must_change_password'])) {
        header('Location: customer_change_password.php'); exit;
    }
}
function currentCustomerId() { return (int)($_SESSION['customer_id'] ?? 0); }
function currentCustomerEmail() { return $_SESSION['customer_email'] ?? ''; }
function currentCustomerName() { return $_SESSION['customer_name'] ?? ''; }
