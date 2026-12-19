<?php
date_default_timezone_set('Asia/Kuala_Lumpur');
require 'includes/db_connect.php'; require 'includes/customer_auth.php'; require 'includes/auth.php'; require_once 'includes/service_catalog.php'; requireCustomerLogin();
$cid=currentCustomerId();
$stmt=$conn->prepare("SELECT a.*, (SELECT CONCAT(r.request_type, ' — ', r.status, IF(r.proposed_date IS NULL,'',CONCAT(' (',r.proposed_date,' ',LEFT(r.proposed_time,5),')'))) FROM appointment_change_requests r WHERE r.appointment_id=a.appointment_id ORDER BY r.request_id DESC LIMIT 1) AS latest_request, (SELECT COUNT(*) FROM appointment_change_requests r WHERE r.appointment_id=a.appointment_id AND r.status='Pending') AS pending_requests FROM appointments a WHERE a.customer_id=? ORDER BY a.appointment_date DESC,a.appointment_time DESC");
$stmt->bind_param('i',$cid); $stmt->execute(); $rows=$stmt->get_result();
$pageTitle='My Appointments'; $currentPage='customer'; include 'includes/header.php';
?>
<div class="page active"><section class="admin-section"><div class="admin-wrap" style="color:var(--text)">
<a class="btn" href="profile.php">Back to profile</a><h1 class="section-title" style="margin:25px 0">My <em>Appointments</em></h1>
<p style="margin-bottom:20px">Requests must be submitted at least 24 hours before your appointment. The salon must approve them; your current booking remains unchanged until then.</p>
<?php if (isset($_GET['message'])): ?><p class="admin-alert success"><?php echo htmlspecialchars($_GET['message']); ?></p><?php endif; ?>
<?php if (isset($_GET['error'])): ?><p class="admin-alert error"><?php echo htmlspecialchars($_GET['error']); ?></p><?php endif; ?>
<?php if ($rows->num_rows === 0): ?><p>No appointments yet.</p><?php endif; ?>
<?php while($a=$rows->fetch_assoc()): $canRequest=in_array($a['status'],['Pending Email Verification','Pending','Confirmed'],true) && strtotime($a['appointment_date'].' '.$a['appointment_time']) >= time()+86400 && !$a['pending_requests']; ?>
<div style="background:var(--dark2);padding:24px;margin:12px 0;border:1px solid rgba(201,169,110,.2)">
<strong>#<?php echo (int)$a['appointment_id']; ?> · <?php echo htmlspecialchars(ss15ServiceLabel($a['service_type'])); ?></strong>
<p><?php echo htmlspecialchars($a['appointment_date'].' '.substr($a['appointment_time'],0,5)); ?> · <?php echo htmlspecialchars($a['status']); ?></p>
<?php if ($a['latest_request']): ?><p>Latest request: <?php echo htmlspecialchars($a['latest_request']); ?></p><?php endif; ?>
<?php if ($canRequest): ?>
 <form method="post" action="customer_request.php" style="display:flex;flex-wrap:wrap;gap:12px;align-items:end;margin-top:15px">
 <?php echo csrfField(); ?><input type="hidden" name="appointment_id" value="<?php echo (int)$a['appointment_id']; ?>">
 <button class="btn" name="request_type" value="cancel" type="submit" onclick="return confirm('Request cancellation? Your booking remains active until approved.');">Request cancellation</button>
 </form>
 <form class="reschedule-form" method="post" action="customer_request.php" data-duration="<?php echo (int)ss15ServiceDuration($a['service_type']); ?>" style="display:flex;flex-wrap:wrap;gap:12px;align-items:end;margin-top:15px">
 <?php echo csrfField(); ?><input type="hidden" name="appointment_id" value="<?php echo (int)$a['appointment_id']; ?>"><input type="hidden" name="request_type" value="reschedule">
 <label>New date <input type="date" name="new_date" min="<?php echo date('Y-m-d'); ?>" required></label>
 <label>New time <select name="new_time" required disabled><option value="">Choose a date first</option></select></label>
 <button class="btn" type="submit">Request reschedule</button>
 <span class="slot-message" role="status" style="width:100%;font-size:.75rem">Times shown are in Malaysia time; the service must finish by 8:00 PM.</span>
 </form>
<?php elseif ($a['pending_requests']): ?><p>Request awaiting admin review.</p><?php endif; ?>
</div><?php endwhile; ?>
</div></section></div>
<script>
document.querySelectorAll('.reschedule-form').forEach(form => {
  const date = form.querySelector('[name="new_date"]');
  const time = form.querySelector('[name="new_time"]');
  const message = form.querySelector('.slot-message');
  let requestNumber = 0;
  date.addEventListener('change', async () => {
    const number = ++requestNumber;
    time.replaceChildren(new Option('Loading times...', ''));
    time.disabled = true;
    if (!date.value || !date.checkValidity()) {
      time.replaceChildren(new Option('Choose today or a future date', ''));
      return;
    }
    try {
      const query = new URLSearchParams({date: date.value, duration: form.dataset.duration});
      const response = await fetch('get_available_slots.php?' + query, {headers: {'Accept': 'application/json'}});
      const data = await response.json();
      if (number !== requestNumber) return;
      if (!response.ok || !data.success || !Array.isArray(data.slots)) throw new Error('Unable to load times');
      time.replaceChildren(new Option(data.slots.length ? 'Select an available time' : 'No available times', ''));
      data.slots.forEach(slot => time.add(new Option(slot, slot)));
      time.disabled = data.slots.length === 0;
      message.textContent = data.slots.length ? 'Malaysia time. The service must finish by 8:00 PM. Availability is checked again by the salon.' : 'No available times for this date. Please choose another date.';
    } catch (err) {
      if (number !== requestNumber) return;
      time.replaceChildren(new Option('Could not load times', ''));
      message.textContent = 'Could not load available times. Please change the date or reload the page.';
    }
  });
});
</script>
<?php $stmt->close(); $conn->close(); include 'includes/footer.php'; ?>
