<?php
date_default_timezone_set('Asia/Kuala_Lumpur');
header('Referrer-Policy: no-referrer'); header('Cache-Control: no-store');
require 'includes/db_connect.php'; require 'includes/auth.php'; require 'includes/send_email.php';
$tokenInput=$_SERVER['REQUEST_METHOD']==='POST' ? ($_POST['token'] ?? '') : ($_GET['token'] ?? '');
$token=is_string($tokenInput) ? $tokenInput : ''; $error=''; $success=''; $valid=false;
if (!preg_match('/^[a-f0-9]{64}$/', $token)) $error='This reset link is invalid or has expired. Please request a new one.';
else {
    $hash=hash('sha256',$token);
    try {
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            if (!verifyCsrf($_POST['csrf_token'] ?? null)) throw new Exception('Invalid security token. Please reload and try again.');
            // Lock customer first, consistently with the reset request path.
            $stmt=$conn->prepare('SELECT customer_id FROM customer_password_reset_tokens WHERE token_hash=?');$stmt->bind_param('s',$hash);$stmt->execute();$idRow=$stmt->get_result()->fetch_assoc();$stmt->close();
            if (!$idRow) throw new Exception('This reset link is invalid or has expired. Please request a new one.');
            $cid=(int)$idRow['customer_id'];$conn->begin_transaction();
            $stmt=$conn->prepare('SELECT customer_name,email FROM customers WHERE customer_id=? FOR UPDATE');$stmt->bind_param('i',$cid);$stmt->execute();$customer=$stmt->get_result()->fetch_assoc();$stmt->close();
            $stmt=$conn->prepare('SELECT reset_id, expires_at, used_at FROM customer_password_reset_tokens WHERE token_hash=? AND customer_id=? FOR UPDATE');$stmt->bind_param('si',$hash,$cid);$stmt->execute();$record=$stmt->get_result()->fetch_assoc();$stmt->close();
            if (!$customer || !$record || $record['used_at'] !== null || strtotime($record['expires_at']) <= time()) throw new Exception('This reset link is invalid or has expired. Please request a new one.');
            // The generated 80-bit temporary password is never stored in plaintext.
            $temporary=bin2hex(random_bytes(10)); $passwordHash=password_hash($temporary,PASSWORD_DEFAULT); $expires=date('Y-m-d H:i:s',time()+3600);
            $subject='Your Temporary Password - SS15 Hair Salon';
            $body=salonEmailLayout('Your Temporary Password','<p>Dear '.htmlspecialchars($customer['customer_name']).',</p><p>Your temporary password is:</p><p style="font-size:20px;font-weight:bold;letter-spacing:2px">'.htmlspecialchars($temporary).'</p><p>It expires in one hour. Log in and choose a new password immediately. Do not share this email.</p>','Customer login',APP_BASE_URL.'/customer_login.php');
            // Keep the old password and link usable if SMTP fails; the database
            // transaction is committed only after the email reports success.
            $sent=sendSalonEmail($customer['email'],$customer['customer_name'],$subject,$body);
            if (!$sent['success']) { error_log('Temporary password email failed: '.($sent['error'] ?? 'unknown')); throw new Exception('Could not send the temporary password email. Please try again or contact the salon.'); }
            $stmt=$conn->prepare('UPDATE customers SET password_hash=?, password_version=password_version+1, must_change_password=1, temporary_password_expires_at=? WHERE customer_id=?');$stmt->bind_param('ssi',$passwordHash,$expires,$cid);if (!$stmt->execute()) throw new Exception('Could not activate the temporary password. Please request a new link.');$stmt->close();
            $stmt=$conn->prepare('UPDATE customer_password_reset_tokens SET used_at=NOW() WHERE customer_id=? AND used_at IS NULL');$stmt->bind_param('i',$cid);if (!$stmt->execute()) throw new Exception('Could not complete the reset.');$stmt->close();
            if (!$conn->commit()) throw new Exception('Could not complete the reset.');
            try { logEmailResult($conn,$cid,null,'temporary_password',$customer['email'],$subject,'sent',null); } catch (Throwable $e) { error_log('Could not log temporary password email: '.$e->getMessage()); }
            $success='Your email has been verified. A temporary password has been sent to your email. It expires in one hour.';
        } else {
            $stmt=$conn->prepare('SELECT expires_at,used_at FROM customer_password_reset_tokens WHERE token_hash=?');$stmt->bind_param('s',$hash);$stmt->execute();$record=$stmt->get_result()->fetch_assoc();$stmt->close();
            if ($record && $record['used_at']===null && strtotime($record['expires_at'])>time()) $valid=true;
            else $error='This reset link is invalid or has expired. Please request a new one.';
        }
    } catch (Throwable $e) {
        $conn->rollback(); $error=$e->getMessage();
        // For a transient mail failure, keep the confirmation button available.
        if (strpos($error,'Could not send the temporary password')===0) $valid=true;
    }
}
$pageTitle='Verify Password Reset | SS15 Hair Salon';$currentPage='customer';include 'includes/header.php';
?>
<div class="page active"><section class="admin-section"><div style="max-width:520px;margin:auto;background:var(--dark2);padding:38px;color:var(--text)">
<h1 class="section-title">Verify <em>Password Reset</em></h1>
<?php if ($error): ?><p class="admin-alert error"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
<?php if ($success): ?><p class="admin-alert success"><?php echo htmlspecialchars($success); ?></p><?php endif; ?>
<?php if ($valid): ?><p style="margin:20px 0">Confirm that you requested this reset. We will email you a temporary password valid for one hour.</p>
<form method="post"><?php echo csrfField(); ?><input type="hidden" name="token" value="<?php echo htmlspecialchars($token,ENT_QUOTES); ?>"><button class="btn btn-solid" type="submit">Confirm and send temporary password</button></form><?php endif; ?>
<p style="margin-top:20px"><a href="customer_login.php">Back to login</a> · <a href="forgot_password.php">Request a new link</a></p>
</div></section></div><?php $conn->close();include 'includes/footer.php'; ?>
