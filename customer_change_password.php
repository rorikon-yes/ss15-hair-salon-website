<?php
date_default_timezone_set('Asia/Kuala_Lumpur');
header('Cache-Control: no-store');
require 'includes/db_connect.php'; require 'includes/customer_auth.php'; require 'includes/auth.php'; requireCustomerLogin(true);
$customerId=currentCustomerId(); $forced=!empty($_SESSION['customer_must_change_password']); $error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $current=is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
    $new=is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
    $confirm=is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) $error='Invalid security token. Please reload and try again.';
    elseif (strlen($new)<8 || strlen($new)>72) $error='Your new password must be 8–72 characters.';
    elseif (!hash_equals($new,$confirm)) $error='New passwords do not match.';
    elseif ($new === $current) $error='Choose a new password different from your current password.';
    else {
        try {
            $conn->begin_transaction();
            $stmt=$conn->prepare('SELECT password_hash,password_version,must_change_password,temporary_password_expires_at FROM customers WHERE customer_id=? FOR UPDATE');$stmt->bind_param('i',$customerId);$stmt->execute();$row=$stmt->get_result()->fetch_assoc();$stmt->close();
            if (!$row || (int)$row['password_version'] !== (int)$_SESSION['customer_password_version']) throw new Exception('Your session has expired. Please sign in again.');
            if (!empty($row['must_change_password']) && (empty($row['temporary_password_expires_at']) || strtotime($row['temporary_password_expires_at'])<=time())) throw new Exception('The temporary password has expired. Please request a new reset.');
            if (!$row['password_hash'] || !password_verify($current,$row['password_hash'])) throw new Exception('Current password is incorrect.');
            $hash=password_hash($new,PASSWORD_DEFAULT);
            $stmt=$conn->prepare('UPDATE customers SET password_hash=?, password_version=password_version+1, must_change_password=0, temporary_password_expires_at=NULL WHERE customer_id=?');$stmt->bind_param('si',$hash,$customerId);if (!$stmt->execute()) throw new Exception('Could not update password.');$stmt->close();
            $stmt=$conn->prepare('UPDATE customer_password_reset_tokens SET used_at=NOW() WHERE customer_id=? AND used_at IS NULL');$stmt->bind_param('i',$customerId);if (!$stmt->execute()) throw new Exception('Could not complete password change.');$stmt->close();
            if (!$conn->commit()) throw new Exception('Could not complete password change.');
            session_regenerate_id(true); $_SESSION['customer_password_version']=(int)$row['password_version']+1; $_SESSION['customer_must_change_password']=0;
            header('Location: profile.php?password_changed=1');exit;
        } catch (Throwable $e) { $conn->rollback(); $error=$e->getMessage(); }
    }
}
$pageTitle='Change Password | SS15 Hair Salon';$currentPage='customer';include 'includes/header.php';
?>
<div class="page active"><section class="admin-section"><div style="max-width:520px;margin:auto;background:var(--dark2);padding:38px;color:var(--text)">
<h1 class="section-title">Change <em>Password</em></h1>
<p style="margin:20px 0"><?php echo $forced ? 'For security, change your temporary password before accessing your profile.' : 'Enter your current password and choose a new one.'; ?></p>
<?php if ($error): ?><div class="admin-alert error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
<form method="post" class="appt-form"><?php echo csrfField(); ?>
<div class="form-field" style="margin-bottom:20px"><label><?php echo $forced ? 'Temporary password' : 'Current password'; ?></label><input type="password" name="current_password" autocomplete="current-password" required></div>
<div class="form-field" style="margin-bottom:20px"><label>New password (8–72 characters)</label><input type="password" name="new_password" minlength="8" maxlength="72" autocomplete="new-password" required></div>
<div class="form-field" style="margin-bottom:20px"><label>Confirm new password</label><input type="password" name="confirm_password" minlength="8" maxlength="72" autocomplete="new-password" required></div>
<button class="form-submit" type="submit">Save new password</button></form>
<p style="margin-top:20px"><a href="<?php echo $forced ? 'customer_logout.php' : 'profile.php'; ?>"><?php echo $forced ? 'Log out' : 'Back to profile'; ?></a></p>
</div></section></div><?php $conn->close();include 'includes/footer.php'; ?>
