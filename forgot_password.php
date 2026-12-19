<?php
date_default_timezone_set('Asia/Kuala_Lumpur');
require 'includes/db_connect.php'; require 'includes/auth.php'; require 'includes/send_email.php';
$error=''; $notice='';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email=is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) $error='Invalid security token. Please reload and try again.';
    elseif (!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>150) $error='Please enter a valid email address.';
    else {
        // Always give the same response, including for unregistered emails.
        $notice='If an account exists for that email, a verification link will be sent. Please check your inbox and spam folder.';
        try {
            $conn->begin_transaction();
            $stmt=$conn->prepare('SELECT customer_id, customer_name, email FROM customers WHERE email=? AND password_hash IS NOT NULL FOR UPDATE');
            $stmt->bind_param('s',$email); $stmt->execute(); $customer=$stmt->get_result()->fetch_assoc(); $stmt->close();
            $rawToken=null;
            if ($customer) {
                $cid=(int)$customer['customer_id'];
                $stmt=$conn->prepare('SELECT COUNT(*) AS n FROM customer_password_reset_tokens WHERE customer_id=? AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)');
                $stmt->bind_param('i',$cid);$stmt->execute();$count=(int)$stmt->get_result()->fetch_assoc()['n'];$stmt->close();
                if ($count < 3) {
                    $rawToken=bin2hex(random_bytes(32)); $hash=hash('sha256',$rawToken); $expires=date('Y-m-d H:i:s',time()+3600);
                    $stmt=$conn->prepare('INSERT INTO customer_password_reset_tokens (customer_id,token_hash,expires_at) VALUES (?,?,?)');
                    $stmt->bind_param('iss',$cid,$hash,$expires); if (!$stmt->execute()) throw new Exception('Could not create reset token.'); $stmt->close();
                }
            }
            if (!$conn->commit()) throw new Exception('Could not save reset request.');
            if ($rawToken !== null) {
                $url=APP_BASE_URL.'/verify_password_reset.php?token='.urlencode($rawToken);
                $subject='Verify Your Password Reset - SS15 Hair Salon';
                $body=salonEmailLayout('Verify Your Password Reset','<p>Dear '.htmlspecialchars($customer['customer_name']).',</p><p>We received a request to reset your password. Confirm using the button below. The verification link expires in one hour.</p><p>If you did not request this, you can ignore this email. Your password will not change.</p>','Verify password reset',$url);
                $result=sendSalonEmail($customer['email'],$customer['customer_name'],$subject,$body);
                logEmailResult($conn,$cid,null,'password_reset_verification',$customer['email'],$subject,$result['success'] ? 'sent' : 'failed',$result['error']);
            }
        } catch (Throwable $e) { $conn->rollback(); error_log('Password reset request failed: '.$e->getMessage()); }
    }
}
$pageTitle='Forgot Password | SS15 Hair Salon'; $currentPage='customer'; include 'includes/header.php';
?>
<div class="page active"><section class="admin-section"><div style="max-width:520px;margin:auto;background:var(--dark2);padding:38px;color:var(--text)">
<h1 class="section-title">Forgot <em>Password</em></h1><p style="margin:20px 0">Enter your registered email. We will send a verification link before issuing a temporary password.</p>
<?php if ($error): ?><div class="admin-alert error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
<?php if ($notice): ?><div class="admin-alert success"><?php echo htmlspecialchars($notice); ?></div><?php endif; ?>
<form method="post" class="appt-form"><?php echo csrfField(); ?><div class="form-field"><label>Email address</label><input type="email" name="email" maxlength="150" autocomplete="email" required></div><button type="submit" class="form-submit" style="margin-top:20px">Send verification link</button></form>
<p style="margin-top:22px"><a href="customer_login.php">Back to login</a></p>
</div></section></div><?php $conn->close(); include 'includes/footer.php'; ?>
