<?php
// Book a selected loyalty reward; the booking and redemption are saved together.
date_default_timezone_set('Asia/Kuala_Lumpur');
require 'includes/db_connect.php';
require 'includes/customer_auth.php';
require 'includes/auth.php';
require_once 'includes/service_catalog.php';
require 'includes/send_email.php';
requireCustomerLogin();

$customerId = currentCustomerId();
$rewards = [
    50 => ['title' => 'Free Basic Haircut', 'service' => 'washcut'],
    100 => ['title' => 'Free Hair Treatment', 'service' => 'hairtreatment'],
    150 => ['title' => '50% Off Next Booking', 'service' => null],
];
$flash = $_SESSION['reward_booking_success'] ?? '';
unset($_SESSION['reward_booking_success']);
$selection = $_SESSION['reward_booking'] ?? null;
$reward = is_array($selection) && ($selection['customer_id'] ?? 0) === $customerId ? ($rewards[$selection['points'] ?? 0] ?? null) : null;
if (!$reward && $flash === '') { header('Location: profile.php'); exit; }

$error = '';
$date = '';
$time = '';
$service = $reward['service'] ?? '';
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $reward) {
    $date = is_string($_POST['date'] ?? null) ? trim($_POST['date']) : '';
    $time = is_string($_POST['time'] ?? null) ? trim($_POST['time']) : '';
    $message = is_string($_POST['message'] ?? null) ? trim($_POST['message']) : '';
    if ($reward['service'] === null) $service = ss15NormalizeServiceKey(is_string($_POST['service'] ?? null) ? $_POST['service'] : '');
    $dateObj = DateTime::createFromFormat('!Y-m-d', $date);
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) $error = 'Invalid security token. Please reload and try again.';
    elseif (!is_string($_POST['booking_nonce'] ?? null) || !hash_equals($selection['nonce'], $_POST['booking_nonce'])) $error = 'This booking form has expired. Please select the reward again.';
    elseif (!$dateObj || $dateObj->format('Y-m-d') !== $date || $date < date('Y-m-d')) $error = 'Please choose a valid date today or later.';
    elseif (!$service || !ss15ServiceExists($service)) $error = 'Please select a valid service.';
    elseif (!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $time)) $error = 'Please select a valid time.';
    elseif ($time < '11:00' || strtotime($date . ' ' . $time) + ss15ServiceDuration($service) * 60 > strtotime($date . ' 20:00') || strtotime($date . ' ' . $time) <= time()) $error = 'Please select a future time within opening hours for this service.';
    elseif (strlen($message) > 2000) $error = 'The message is too long.';
    else {
        $points = (int)$selection['points'];
        $negativePoints = -$points;
        $price = ss15ServiceMinimumPrice($service);
        // Complimentary rewards earn no new points; the discount uses the
        // existing minimum-price earning rule, not a calculated final bill.
        $eligible = $points === 150 ? ss15PointsForService($service) : 0;
        $title = $reward['title'];
        $timeSql = $time . ':00';
        $status = 'Pending Email Verification';
        $lockName = 'ss15_slot_' . $date . '_' . str_replace(':', '', $time);
        $lock = $conn->prepare('SELECT GET_LOCK(?, 5) AS acquired');
        $lock->bind_param('s', $lockName);
        $lock->execute();
        $gotLock = (int)($lock->get_result()->fetch_assoc()['acquired'] ?? 0);
        $lock->close();
        if (!$gotLock) $error = 'Could not reserve the slot. Please try again.';
        else {
            $conn->begin_transaction();
            try {
                $stmt = $conn->prepare("SELECT appointment_id FROM appointments WHERE appointment_date = ? AND appointment_time = ? AND status <> 'Cancelled' LIMIT 1");
                if (!$stmt) throw new Exception('Slot check failed');
                $stmt->bind_param('ss', $date, $timeSql);
                if (!$stmt->execute()) throw new Exception('Slot check failed');
                $taken = $stmt->get_result()->fetch_assoc(); $stmt->close();
                if ($taken) throw new Exception('This time slot is already booked. Please choose another.');
                $stmt = $conn->prepare('UPDATE customers SET loyalty_points = loyalty_points - ? WHERE customer_id = ? AND loyalty_points >= ?');
                if (!$stmt) throw new Exception('Points deduction failed');
                $stmt->bind_param('iii', $points, $customerId, $points);
                if (!$stmt->execute()) throw new Exception('Points deduction failed');
                $affected = $stmt->affected_rows; $stmt->close();
                if ($affected !== 1) throw new Exception('Not enough points to redeem this reward.');
                $stmt = $conn->prepare('INSERT INTO appointments (customer_id, service_type, service_price_min, loyalty_points_eligible, reward_title, reward_points, appointment_date, appointment_time, message, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                if (!$stmt) throw new Exception('Appointment could not be saved');
                $stmt->bind_param('isdisissss', $customerId, $service, $price, $eligible, $title, $points, $date, $timeSql, $message, $status);
                if (!$stmt->execute()) throw new Exception('Appointment could not be saved');
                $appointmentId = (int)$stmt->insert_id; $stmt->close();
                $description = 'Redeemed: ' . $title . ' for appointment #' . $appointmentId;
                $stmt = $conn->prepare("INSERT INTO loyalty_transactions (customer_id, points, type, description, reference_type, reference_id) VALUES (?, ?, 'redeem', ?, 'appointment', ?)");
                if (!$stmt) throw new Exception('Redemption record could not be saved');
                $stmt->bind_param('iisi', $customerId, $negativePoints, $description, $appointmentId);
                if (!$stmt->execute()) throw new Exception('Redemption record could not be saved');
                $stmt->close();
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', time() + 86400);
                $stmt = $conn->prepare('INSERT INTO email_verification_tokens (customer_id, appointment_id, token, expires_at) VALUES (?, ?, ?, ?)');
                if (!$stmt) throw new Exception('Verification token could not be saved');
                $stmt->bind_param('iiss', $customerId, $appointmentId, $token, $expires);
                if (!$stmt->execute()) throw new Exception('Verification token could not be saved');
                $stmt->close();
                if (!$conn->commit()) throw new Exception('Booking could not be committed');
                unset($_SESSION['reward_booking']);
                $stmt = $conn->prepare('SELECT customer_name, email FROM customers WHERE customer_id = ?');
                $stmt->bind_param('i', $customerId); $stmt->execute(); $customer = $stmt->get_result()->fetch_assoc(); $stmt->close();
                try {
                    $email = sendVerificationEmail($conn, $customerId, $appointmentId, $customer['customer_name'], $customer['email'], $token, $date, $time);
                } catch (Throwable $emailError) { $email = ['success' => false]; }
                $_SESSION['reward_booking_success'] = 'Appointment #' . $appointmentId . ' booked; ' . $points . ' points deducted. ' . ($email['success'] ? 'Please check your email to verify your booking.' : 'Verification email could not be sent; please contact the salon.');
                $unlock = $conn->prepare('SELECT RELEASE_LOCK(?)'); $unlock->bind_param('s', $lockName); $unlock->execute(); $unlock->close();
                header('Location: reward_booking.php'); exit;
            } catch (Throwable $e) {
                $conn->rollback();
                $error = in_array($e->getMessage(), ['This time slot is already booked. Please choose another.', 'Not enough points to redeem this reward.'], true) ? $e->getMessage() : 'Booking failed. No points were deducted. Please try again.';
            }
            $unlock = $conn->prepare('SELECT RELEASE_LOCK(?)'); $unlock->bind_param('s', $lockName); $unlock->execute(); $unlock->close();
        }
    }
}
$pageTitle = 'Book Reward | SS15 Hair Salon'; $currentPage = 'customer';
include 'includes/header.php';
?>
<div class="page active"><section style="padding:90px 32px;background:var(--dark);"><div style="max-width:680px;margin:auto;background:var(--dark2);border:1px solid var(--gold);padding:36px;">
  <p class="section-label">Loyalty rewards</p><h1 class="section-title">Book Your <em>Reward</em></h1>
  <?php if ($flash !== ''): ?>
    <p style="color:#9ce0a7;line-height:1.7"><?php echo htmlspecialchars($flash); ?></p><a class="btn" href="profile.php">Back to profile</a>
  <?php else: ?>
    <p style="color:var(--gold);margin:20px 0"><?php echo htmlspecialchars($reward['title']); ?> · <?php echo (int)$selection['points']; ?> points</p>
    <p style="color:var(--text);margin-bottom:20px">Points are deducted only after the appointment is saved. <?php echo $reward['service'] === null ? 'Choose the service for your 50% discount.' : 'Your reward service is fixed.'; ?></p>
    <?php if ($error !== ''): ?><p role="alert" style="color:#ff9d9d;margin-bottom:18px"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
    <form method="post" style="display:grid;gap:18px;color:var(--text)">
      <?php echo csrfField(); ?><input type="hidden" name="booking_nonce" value="<?php echo htmlspecialchars($selection['nonce'], ENT_QUOTES); ?>">
      <?php if ($reward['service'] === null): ?>
        <label>Service <select id="reward-service" name="service" required><option value="">Select a service</option><?php foreach (ss15ServiceCatalog() as $key => $meta): ?><option value="<?php echo htmlspecialchars($key); ?>" data-duration="<?php echo (int)$meta['duration']; ?>" <?php echo $service === $key ? 'selected' : ''; ?>><?php echo htmlspecialchars($meta['label']); ?> (<?php echo (int)$meta['duration']; ?> min)</option><?php endforeach; ?></select></label>
      <?php else: ?>
        <p>Service: <strong><?php echo htmlspecialchars(ss15ServiceLabel($service)); ?></strong> (<?php echo ss15ServiceDuration($service); ?> min)</p><input type="hidden" id="fixed-duration" value="<?php echo ss15ServiceDuration($service); ?>">
      <?php endif; ?>
      <label>Date <input id="reward-date" type="date" name="date" min="<?php echo date('Y-m-d'); ?>" value="<?php echo htmlspecialchars($date); ?>" required></label>
      <label>Time <select id="reward-time" name="time" required><option value="">Select date and service first</option></select></label>
      <label>Message (optional) <textarea name="message" maxlength="2000"><?php echo htmlspecialchars($message); ?></textarea></label>
      <button class="btn btn-solid" type="submit">Book and redeem</button><a class="btn" href="profile.php">Cancel</a>
    </form>
    <script>
      const rd=document.getElementById('reward-date'), rs=document.getElementById('reward-service'), rt=document.getElementById('reward-time');
      async function loadRewardSlots(){
        const option=rs && rs.options[rs.selectedIndex]; const duration=rs ? (option && option.dataset.duration) : document.getElementById('fixed-duration').value;
        rt.innerHTML='<option value="">Select an available time</option>'; if(!rd.value || !duration) return;
        try { const res=await fetch('get_available_slots.php?date='+encodeURIComponent(rd.value)+'&duration='+encodeURIComponent(duration)); const data=await res.json(); if(!data.success) throw Error(); for(const slot of data.slots){const o=document.createElement('option');o.value=slot;o.textContent=slot;rt.appendChild(o);} if(!data.slots.length) rt.firstChild.textContent='No slots available'; }
        catch(e){rt.firstChild.textContent='Could not load slots; please try again';}
      }
      rd.addEventListener('change',loadRewardSlots); if(rs) rs.addEventListener('change',loadRewardSlots); if(rd.value) loadRewardSlots();
    </script>
  <?php endif; ?>
</div></section></div>
<?php $conn->close(); include 'includes/footer.php'; ?>
