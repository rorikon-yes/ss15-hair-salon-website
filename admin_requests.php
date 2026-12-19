<?php
date_default_timezone_set('Asia/Kuala_Lumpur');
require 'includes/db_connect.php'; require 'includes/auth.php'; require_once 'includes/service_catalog.php'; requireAdminLogin();
$rows=$conn->query("SELECT r.*,a.appointment_date,a.appointment_time,a.status AS appointment_status,a.service_type,c.customer_name,c.email FROM appointment_change_requests r JOIN appointments a ON a.appointment_id=r.appointment_id JOIN customers c ON c.customer_id=r.customer_id WHERE r.status='Pending' ORDER BY r.created_at ASC,r.request_id ASC");
$pageTitle='Appointment Requests';$currentPage='admin'; include 'includes/header.php';
?>
<div class="page active"><section class="admin-section"><div class="admin-wrap" style="color:var(--text)"><a class="btn" href="admin_dashboard.php">Back to dashboard</a><h1 class="section-title" style="margin:25px 0">Appointment <em>Requests</em></h1>
<?php if (isset($_GET['message'])): ?><p class="admin-alert success"><?php echo htmlspecialchars($_GET['message']); ?></p><?php endif; ?>
<?php if (isset($_GET['error'])): ?><p class="admin-alert error"><?php echo htmlspecialchars($_GET['error']); ?></p><?php endif; ?>
<?php if ($rows->num_rows===0): ?><p>No pending requests.</p><?php endif; ?>
<?php while($r=$rows->fetch_assoc()): ?><div style="padding:22px;background:var(--dark2);margin:12px 0">
<strong><?php echo htmlspecialchars(ucfirst($r['request_type'])); ?> · Appointment #<?php echo (int)$r['appointment_id']; ?></strong>
<p><?php echo htmlspecialchars($r['customer_name'].' · '.$r['email']); ?></p><p>Current: <?php echo htmlspecialchars($r['appointment_date'].' '.substr($r['appointment_time'],0,5).' · '.ss15ServiceLabel($r['service_type']).' · '.$r['appointment_status']); ?></p>
<?php if ($r['proposed_date']): ?><p>Requested: <?php echo htmlspecialchars($r['proposed_date'].' '.substr($r['proposed_time'],0,5)); ?></p><?php endif; ?>
<form method="post" action="admin_review_request.php" style="display:flex;gap:12px;margin-top:15px"><?php echo csrfField(); ?><input type="hidden" name="request_id" value="<?php echo (int)$r['request_id']; ?>"><button class="btn btn-solid" name="decision" value="approve">Approve</button><button class="btn" name="decision" value="reject">Reject</button></form>
</div><?php endwhile; ?></div></section></div><?php $conn->close();include 'includes/footer.php'; ?>
