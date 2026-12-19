<?php
$pageTitle = 'My Profile | SS15 Hair Salon';
$currentPage = 'customer';
require 'includes/db_connect.php';
require 'includes/customer_auth.php';
require 'includes/auth.php';
require_once 'includes/service_catalog.php';
requireCustomerLogin();

$customerId = currentCustomerId();
$customerEmail = currentCustomerEmail();
$customerName = currentCustomerName();
date_default_timezone_set('Asia/Kuala_Lumpur');

// Fetch customer profile
$stmt = $conn->prepare("SELECT customer_name, email, contact, face_shape, height, hair_type, loyalty_points, email_verified, email_verified_at, created_at FROM customers WHERE customer_id = ? LIMIT 1");
$stmt->bind_param('i', $customerId);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$customer) {
    session_destroy();
    header('Location: customer_login.php');
    exit;
}

// Loyalty rewards configuration (points needed => reward)
$rewards = [
    ['points' => 50,  'title' => 'Free Basic Haircut', 'description' => 'Redeem for a complimentary basic haircut (wash & cut).'],
    ['points' => 100, 'title' => 'Free Hair Treatment', 'description' => 'Redeem for a complimentary hair treatment.'],
    ['points' => 150, 'title' => '50% Off Next Booking', 'description' => 'Redeem for 50% off your next appointment.'],
];

// Select a reward for booking; points are deducted only when booking succeeds.
$redeemMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['redeem_reward'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $redeemMessage = 'Invalid security token. Please reload and try again.';
    } else {
        $selected = $_POST['redeem_points'] ?? '';
        $reward = null;
        if (is_string($selected) && ctype_digit($selected)) {
            foreach ($rewards as $r) if ($r['points'] === (int)$selected) { $reward = $r; break; }
        }
        if (!$reward) $redeemMessage = 'Invalid reward selection.';
        elseif ((int)$customer['loyalty_points'] < $reward['points']) $redeemMessage = 'Not enough points to redeem this reward.';
        else {
            $_SESSION['reward_booking'] = ['points' => $reward['points'], 'customer_id' => $customerId, 'nonce' => bin2hex(random_bytes(24))];
            header('Location: reward_booking.php');
            exit;
        }
    }
}

// Show the earliest upcoming active appointment in Malaysia local time.
$nextBooking = null;
$nowDate = date('Y-m-d');
$nowTime = date('H:i:s');
$stmt = $conn->prepare("SELECT appointment_id, appointment_date, appointment_time, service_type, status, reward_title, promotion_title
                        FROM appointments
                        WHERE customer_id = ?
                          AND status IN ('Pending Email Verification', 'Pending', 'Confirmed')
                          AND (appointment_date > ? OR (appointment_date = ? AND appointment_time >= ?))
                        ORDER BY appointment_date ASC, appointment_time ASC, appointment_id ASC LIMIT 1");
$stmt->bind_param('isss', $customerId, $nowDate, $nowDate, $nowTime);
$stmt->execute();
$nextBooking = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch loyalty transaction history
$loyaltyHistory = [];
$stmt = $conn->prepare("SELECT points, type, description, created_at FROM loyalty_transactions WHERE customer_id = ? ORDER BY created_at DESC LIMIT 20");
$stmt->bind_param('i', $customerId);
$stmt->execute();
$lr = $stmt->get_result();
while ($row = $lr->fetch_assoc()) {
    $loyaltyHistory[] = $row;
}
$stmt->close();

// Fetch service history (past appointments completed)
$serviceHistory = [];
$stmt = $conn->prepare("SELECT a.appointment_id, a.appointment_date, a.appointment_time, a.status, a.message, a.service_type, a.service_price_min, a.loyalty_points_eligible, a.loyalty_points_awarded, a.loyalty_points_credited, a.reward_title FROM appointments a WHERE a.customer_id = ? AND a.status IN ('Completed', 'Confirmed') ORDER BY a.appointment_date DESC, a.appointment_time DESC LIMIT 20");
$stmt->bind_param('i', $customerId);
$stmt->execute();
$sr = $stmt->get_result();
while ($row = $sr->fetch_assoc()) {
    $serviceHistory[] = $row;
}
$stmt->close();

// Check for re-apply reminders (e.g. colour treatment 3 months follow-up)
$reminders = [];
$threeMonthsAgo = date('Y-m-d', strtotime('-3 months'));
$stmt = $conn->prepare("SELECT a.appointment_id, a.appointment_date, a.message FROM appointments a WHERE a.customer_id = ? AND a.status = 'Completed' AND a.message LIKE '%colour%' AND a.appointment_date <= ? ORDER BY a.appointment_date DESC LIMIT 5");
$stmt->bind_param('is', $customerId, $threeMonthsAgo);
$stmt->execute();
$rr = $stmt->get_result();
while ($row = $rr->fetch_assoc()) {
    $reminders[] = $row;
}
$stmt->close();

// Fetch gallery bookmarks
$bookmarks = [];
$stmt = $conn->prepare("SELECT bookmark_id, image_url, image_title, created_at FROM gallery_bookmarks WHERE customer_id = ? ORDER BY created_at DESC LIMIT 20");
$stmt->bind_param('i', $customerId);
$stmt->execute();
$br = $stmt->get_result();
while ($row = $br->fetch_assoc()) {
    $bookmarks[] = $row;
}
$stmt->close();

// Hairstyle recommendations based on face shape (NO product/treatment recommendations)
$faceShape = $customer['face_shape'] ?? '';
$hairstyleRecommendations = [];
if ($faceShape !== '') {
    $recMap = [
        'oval' => [
            'Most hairstyles suit oval faces.',
            'Try: long layers, bob cut, pixie cut, blunt cut.',
            'Avoid: extremely heavy bangs that cover the forehead.',
        ],
        'square' => [
            'Soft layers and wavy cuts soften angular jawlines.',
            'Try: textured bob, wavy lob, curtain bangs, long layered cut.',
            'Avoid: blunt one-length cuts with straight bangs.',
        ],
        'round' => [
            'Height and length help elongate round faces.',
            'Try: long layers, high ponytail styles, asymmetric bob, side-swept bangs.',
            'Avoid: chin-length blunt bobs with center part.',
        ],
        'heart' => [
            'Chin-length or longer styles balance a wider forehead.',
            'Try: side-swept bangs, layered lob, wavy medium length, tuck-behind styles.',
            'Avoid: very short pixie with full volume at crown.',
        ],
        'diamond' => [
            'Styles that add width at forehead and chin work well.',
            'Try: chin-length bob, layered cut with wispy fringe, shoulder-length waves.',
            'Avoid: very short sleek cuts that emphasize narrow chin.',
        ],
        'oblong' => [
            'Bangs and volume at sides help shorten long face appearance.',
            'Try: blunt bob with bangs, wavy lob, layered cut with curtain fringe.',
            'Avoid: very long straight hair with no layers.',
        ],
    ];
    $hairstyleRecommendations = $recMap[$faceShape] ?? [];
}

// Count unverified appointments for pending reminder
$pendingCount = 0;
$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM appointments WHERE customer_id = ? AND status = 'Pending Email Verification'");
$stmt->bind_param('i', $customerId);
$stmt->execute();
$pc = $stmt->get_result()->fetch_assoc();
$pendingCount = (int)($pc['total'] ?? 0);
$stmt->close();

$conn->close();
include 'includes/header.php';
?>

<div class="page active" id="page-profile">
  <div class="page-hero">
    <div class="page-hero-overlay"></div>
    <div class="page-hero-content">
      <p>My Profile</p>
      <h1>Your <em>Profile</em></h1>
    </div>
  </div>

  <section style="padding:90px 32px;background:var(--dark);">
    <div style="max-width:1100px;margin:0 auto;">

      <?php if (isset($_GET['password_changed'])): ?><div class="admin-alert success">Your password has been changed.</div><?php endif; ?>
      <!-- Customer Nav / Back -->
      <div style="display:flex;gap:12px;margin-bottom:32px;flex-wrap:wrap;align-items:center;">
        <a class="btn" href="index.php">Back to Website</a>
        <a class="btn" href="customer_appointments.php">My Appointments &amp; Requests</a>
        <a class="btn" href="customer_change_password.php">Change Password</a>
        <a class="btn btn-solid" href="customer_logout.php">Logout</a>
        <?php if ($pendingCount > 0): ?>
          <a class="btn" href="resend_verification.php" style="color:#ff9d9d;border-color:#ff9d9d;"><?php echo $pendingCount; ?> email verification pending — resend email</a>
        <?php endif; ?>
      </div>

      <!-- Next upcoming appointment -->
      <div style="background:var(--dark2);border:1px solid var(--gold);padding:34px;margin-bottom:32px;">
        <p class="section-label">Your next booking</p>
        <h2 class="section-title" style="margin-bottom:18px;">Upcoming <em>Appointment</em></h2>
        <?php if ($nextBooking): ?>
          <div style="display:flex;flex-wrap:wrap;gap:18px 36px;font-size:.85rem;line-height:1.8;color:var(--text);">
            <div><strong style="color:var(--gold);">Date:</strong> <?php echo htmlspecialchars(date('l, d M Y', strtotime($nextBooking['appointment_date']))); ?></div>
            <div><strong style="color:var(--gold);">Time:</strong> <?php echo htmlspecialchars(date('g:i A', strtotime($nextBooking['appointment_time']))); ?> (Malaysia time)</div>
            <div><strong style="color:var(--gold);">Service:</strong> <?php echo htmlspecialchars(ss15ServiceLabel($nextBooking['service_type'] ?? '')); ?></div>
            <div><strong style="color:var(--gold);">Status:</strong> <?php echo htmlspecialchars($nextBooking['status']); ?></div>
            <?php if (!empty($nextBooking['promotion_title'])): ?><div><strong style="color:var(--gold);">Promotion requested:</strong> <?php echo htmlspecialchars($nextBooking['promotion_title']); ?></div><?php endif; ?>
            <?php if (!empty($nextBooking['reward_title'])): ?><div><strong style="color:var(--gold);">Reward:</strong> <?php echo htmlspecialchars($nextBooking['reward_title']); ?></div><?php endif; ?>
          </div>
          <?php if ($nextBooking['status'] === 'Pending Email Verification'): ?>
            <p style="margin-top:14px;font-size:.75rem;color:#ffb4a9;">Please check your email and verify your booking request.</p>
          <?php elseif ($nextBooking['status'] === 'Pending'): ?>
            <p style="margin-top:14px;font-size:.75rem;color:rgba(212,207,199,.7);">Awaiting salon confirmation.</p>
          <?php endif; ?>
        <?php else: ?>
          <p style="font-size:.8rem;color:rgba(212,207,199,.7);margin-bottom:18px;">You have no upcoming appointments.</p>
          <a class="btn" href="index.php">Book an appointment</a>
        <?php endif; ?>
      </div>

      <!-- Profile Info + Points -->
      <div style="display:grid;grid-template-columns:1fr 340px;gap:32px;margin-bottom:40px;">
        <div style="background:var(--dark2);border:1px solid rgba(201,169,110,.12);padding:34px;">
          <p class="section-label">Profile Details</p>
          <h2 class="section-title" style="margin-bottom:24px;">Hello, <em><?php echo htmlspecialchars($customerName); ?></em></h2>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;text-align:left;font-size:.78rem;line-height:1.8;">
            <div><strong style="color:var(--gold);">Email:</strong> <?php echo htmlspecialchars($customerEmail); ?></div>
            <div><strong style="color:var(--gold);">Contact:</strong> <?php echo htmlspecialchars($customer['contact'] ?? '-'); ?></div>
            <div><strong style="color:var(--gold);">Face Shape:</strong> <?php echo htmlspecialchars(ucfirst($customer['face_shape'] ?? 'Not set')); ?></div>
            <div><strong style="color:var(--gold);">Height:</strong> <?php echo htmlspecialchars($customer['height'] ?? 'Not set'); ?></div>
            <div><strong style="color:var(--gold);">Hair Type:</strong> <?php echo htmlspecialchars(ucfirst($customer['hair_type'] ?? 'Not set')); ?></div>
            <div><strong style="color:var(--gold);">Member Since:</strong> <?php echo htmlspecialchars(date('d M Y', strtotime($customer['created_at']))); ?></div>
          </div>
          <p style="margin-top:24px;font-size:.72rem;color:rgba(212,207,199,.6);">
            <?php echo $customer['email_verified'] ? 'Email verified on ' . date('d M Y', strtotime($customer['email_verified_at'])) : 'Email not yet verified.'; ?>
          </p>
        </div>

        <!-- Loyalty Points Card -->
        <div style="background:linear-gradient(135deg,#161616,#1e1e1e);border:1px solid var(--gold);padding:34px;text-align:center;position:relative;overflow:hidden;">
          <div style="position:absolute;top:-40px;right:-40px;width:120px;height:120px;background:rgba(201,169,110,.12);border-radius:50%;"></div>
          <p class="section-label" style="color:var(--gold);">Loyalty Points</p>
          <h2 style="font-family:'Cormorant Garamond',serif;font-size:4rem;color:var(--gold);margin:10px 0 6px;"><strong><?php echo (int)($customer['loyalty_points'] ?? 0); ?></strong> pts</h2>
          <p style="font-size:.72rem;color:rgba(212,207,199,.7);margin-bottom:24px;">Earn 1 point per RM10 of the service's minimum price. Points are added after an appointment is marked Completed.</p>
          <?php
          $balance = (int)$customer['loyalty_points']; $nextReward = null;
          foreach ($rewards as $r) if ($balance < $r['points']) { $nextReward = $r; break; }
          if ($nextReward): $needed = $nextReward['points'] - $balance; $percent = max(0, min(100, ($balance / $nextReward['points']) * 100)); ?>
            <div style="margin-bottom:24px;text-align:left;font-size:.72rem;color:var(--text)">
              <p><?php echo (int)$needed; ?> more points until <?php echo htmlspecialchars($nextReward['title']); ?> (<?php echo (int)$nextReward['points']; ?> pts).</p>
              <div role="progressbar" aria-label="Progress towards next reward" aria-valuemin="0" aria-valuemax="<?php echo (int)$nextReward['points']; ?>" aria-valuenow="<?php echo max(0,$balance); ?>" style="height:10px;background:#333;border-radius:8px;margin-top:8px;overflow:hidden"><div style="width:<?php echo (float)$percent; ?>%;height:100%;background:var(--gold)"></div></div>
            </div>
          <?php else: ?><p style="color:var(--gold);margin-bottom:24px">You have enough points for every listed reward.</p><?php endif; ?>

          <?php if ($redeemMessage !== ''): ?>
            <div style="margin-bottom:18px;padding:12px;background:<?php echo strpos($redeemMessage, 'successfully') !== false ? 'rgba(80,200,120,.12)' : 'rgba(220,60,60,.12)'; ?>;border:1px solid <?php echo strpos($redeemMessage, 'successfully') !== false ? '#9ce0a7' : '#ff9d9d'; ?>;color:<?php echo strpos($redeemMessage, 'successfully') !== false ? '#9ce0a7' : '#ff9d9d'; ?>;font-size:.7rem;text-align:left;border-radius:4px;">
              <?php echo htmlspecialchars($redeemMessage); ?>
            </div>
          <?php endif; ?>

          <h3 style="font-size:.85rem;color:var(--white);margin-bottom:18px;letter-spacing:.1em;text-transform:uppercase;">Redeem Your Points</h3>
          <form method="POST" action="profile.php" style="display:flex;flex-direction:column;gap:10px;">
            <?php echo csrfField(); ?>
            <?php foreach ($rewards as $reward): ?>
              <label style="display:flex;align-items:center;gap:10px;cursor:pointer;font-size:.75rem;padding:10px;border:1px solid rgba(201,169,110,.25);border-radius:6px;background:var(--dark3);<?php echo ((int)($customer['loyalty_points'] ?? 0) < $reward['points']) ? 'opacity:.55;pointer-events:none;' : ''; ?>">
                <input type="radio" name="redeem_points" value="<?php echo $reward['points']; ?>" required
                       <?php echo ((int)($customer['loyalty_points'] ?? 0) < $reward['points']) ? 'disabled' : ''; ?>>
                <div>
                  <strong style="color:var(--gold);"><?php echo htmlspecialchars($reward['title']); ?></strong><br>
                  <span style="font-size:.68rem;color:rgba(212,207,199,.65);"><?php echo htmlspecialchars($reward['description']); ?></span>
                </div>
                <span style="margin-left:auto;color:var(--gold);font-weight:bold;"><?php echo $reward['points']; ?> pts</span>
              </label>
            <?php endforeach; ?>
            <button type="submit" name="redeem_reward" value="1" class="form-submit" style="width:100%;margin-top:10px;<?php echo ((int)($customer['loyalty_points'] ?? 0) < 50) ? 'opacity:.5;pointer-events:none;' : ''; ?>">Redeem Selected Reward</button>
          </form>
        </div>
      </div>

      <!-- Hairstyle Recommendations (based on face shape, NO product/treatment recs) -->
      <?php if ($faceShape !== ''): ?>
        <div style="background:var(--dark2);border:1px solid rgba(201,169,110,.12);padding:34px;margin-bottom:40px;">
          <p class="section-label">Hairstyle Recommendation</p>
          <h2 class="section-title" style="margin-bottom:16px;">Styles for <em><?php echo htmlspecialchars(ucfirst($faceShape)); ?></em> Face Shape</h2>
          <ul style="list-style:none;padding:0;margin:0 0 18px;font-size:.8rem;line-height:2;">
            <?php foreach ($hairstyleRecommendations as $rec): ?>
              <li style="margin-bottom:8px;padding-left:20px;position:relative;"><?php echo htmlspecialchars($rec); ?></li>
            <?php endforeach; ?>
          </ul>
          <p style="font-size:.72rem;color:rgba(212,207,199,.6);">Tip: Book an appointment and mention your preferred style so our stylists can prepare.</p>
        </div>
      <?php endif; ?>

      <!-- Service History -->
      <div style="background:var(--dark2);border:1px solid rgba(201,169,110,.12);padding:34px;margin-bottom:40px;">
        <p class="section-label">Service History</p>
        <h2 class="section-title" style="margin-bottom:16px;">Past <em>Services</em></h2>
        <?php if (empty($serviceHistory)): ?>
          <p style="font-size:.78rem;color:rgba(212,207,199,.65);">No completed services yet. Book your first appointment to start earning points!</p>
        <?php else: ?>
          <table style="width:100%;border-collapse:collapse;font-size:.78rem;">
            <thead>
              <tr style="border-bottom:2px solid var(--gold);">
                <th style="text-align:left;padding:10px;color:var(--gold);font-size:.65rem;letter-spacing:.15em;text-transform:uppercase;">Service</th>
                <th style="text-align:left;padding:10px;color:var(--gold);font-size:.65rem;letter-spacing:.15em;text-transform:uppercase;">Date</th>
                <th style="text-align:left;padding:10px;color:var(--gold);font-size:.65rem;letter-spacing:.15em;text-transform:uppercase;">Time</th>
                <th style="text-align:left;padding:10px;color:var(--gold);font-size:.65rem;letter-spacing:.15em;text-transform:uppercase;">Status</th>
                <th style="text-align:left;padding:10px;color:var(--gold);font-size:.65rem;letter-spacing:.15em;text-transform:uppercase;">Points</th>
                <th style="text-align:left;padding:10px;color:var(--gold);font-size:.65rem;letter-spacing:.15em;text-transform:uppercase;">Notes</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($serviceHistory as $svc): ?>
                <?php
                  $serviceLabel = $svc['service_type'] ? ss15ServiceLabel($svc['service_type']) : ($svc['message'] ?: 'Hair Service');
                  $awardedPoints = (int)($svc['loyalty_points_awarded'] ?? 0);
                  $eligiblePoints = (int)($svc['loyalty_points_eligible'] ?? 0);
                  if ($awardedPoints > 0) {
                      $pointsLabel = '+' . $awardedPoints . ' pts';
                  } elseif ($eligiblePoints > 0) {
                      $pointsLabel = $eligiblePoints . ' pts on completion';
                  } else {
                      $pointsLabel = '—';
                  }
                  $statusClass = strtolower(str_replace(' ', '-', $svc['status']));
                ?>
                <tr style="border-bottom:1px solid rgba(201,169,110,.08);">
                  <td style="padding:10px;color:var(--text);"><?php echo htmlspecialchars($serviceLabel); ?><?php if (!empty($svc['reward_title'])): ?><br><small>Reward: <?php echo htmlspecialchars($svc['reward_title']); ?></small><?php endif; ?></td>
                  <td style="padding:10px;color:var(--text);"><?php echo htmlspecialchars($svc['appointment_date']); ?></td>
                  <td style="padding:10px;color:var(--text);"><?php echo htmlspecialchars(substr($svc['appointment_time'], 0, 5)); ?></td>
                  <td style="padding:10px;"><span class="status-pill status-<?php echo htmlspecialchars($statusClass); ?>"><?php echo htmlspecialchars($svc['status']); ?></span></td>
                  <td style="padding:10px;color:#9ce0a7;"><?php echo htmlspecialchars($pointsLabel); ?></td>
                  <td style="padding:10px;color:rgba(212,207,199,.6);"><?php echo htmlspecialchars($svc['message'] ?: '-'); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>

      <!-- Points History -->
      <div style="background:var(--dark2);border:1px solid rgba(201,169,110,.12);padding:34px;margin-bottom:40px;">
        <p class="section-label">Loyalty Ledger</p>
        <h2 class="section-title" style="margin-bottom:16px;">Points <em>History</em></h2>
        <?php if (empty($loyaltyHistory)): ?>
          <p style="font-size:.78rem;color:rgba(212,207,199,.65);">No points activity yet. Complete an appointment to start earning points.</p>
        <?php else: ?>
          <ul style="list-style:none;padding:0;margin:0;">
            <?php foreach ($loyaltyHistory as $entry): ?>
              <?php $entryPoints = (int)$entry['points']; ?>
              <li style="padding:12px 0;border-bottom:1px solid rgba(201,169,110,.08);display:flex;justify-content:space-between;gap:16px;align-items:flex-start;">
                <div>
                  <strong style="color:<?php echo $entryPoints > 0 ? '#9ce0a7' : '#ff9d9d'; ?>;">
                    <?php echo $entryPoints > 0 ? '+' : ''; ?><?php echo $entryPoints; ?> pts
                  </strong><br>
                  <span style="font-size:.72rem;color:rgba(212,207,199,.65);"><?php echo htmlspecialchars($entry['description']); ?></span>
                </div>
                <span style="font-size:.65rem;color:rgba(212,207,199,.5);white-space:nowrap;">
                  <?php echo htmlspecialchars(ucfirst($entry['type'])); ?> · <?php echo htmlspecialchars(date('d M Y', strtotime($entry['created_at']))); ?>
                </span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>

      <!-- Re-apply Reminders -->
      <div style="background:var(--dark2);border:1px solid rgba(201,169,110,.12);padding:34px;margin-bottom:40px;">
        <p class="section-label">Reminders</p>
        <h2 class="section-title" style="margin-bottom:16px;">Re-apply <em>Follow-ups</em></h2>
        <?php if (empty($reminders)): ?>
          <p style="font-size:.78rem;color:rgba(212,207,199,.65);">No reminders at the moment. We'll notify you when it's time to re-apply colour (3-month follow-up).</p>
        <?php else: ?>
          <p style="font-size:.78rem;color:rgba(212,207,199,.65);margin-bottom:14px;">Based on your past colour services, here's when you may want to re-apply:</p>
          <ul style="list-style:none;padding:0;">
            <?php foreach ($reminders as $rem): ?>
              <li style="padding:12px;border:1px solid rgba(201,169,110,.12);margin-bottom:8px;border-radius:4px;display:flex;justify-content:space-between;align-items:center;">
                <div>
                  <strong style="color:var(--gold);">Colour Touch-up Reminder</strong><br>
                  <span style="font-size:.72rem;color:rgba(212,207,199,.65);">Last service: <?php echo htmlspecialchars($rem['appointment_date']); ?> · <?php echo htmlspecialchars(substr($rem['message'] ?: 'Hair colour', 0, 40)); ?></span>
                </div>
                <a class="btn btn-solid" href="index.php" style="font-size:.65rem;padding:8px 18px;">Book Now</a>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>

      <!-- Gallery Bookmarks -->
      <div style="background:var(--dark2);border:1px solid rgba(201,169,110,.12);padding:34px;">
        <p class="section-label">Saved Styles</p>
        <h2 class="section-title" style="margin-bottom:16px;">Bookmarked <em>Gallery</em></h2>
        <?php if (empty($bookmarks)): ?>
          <p style="font-size:.78rem;color:rgba(212,207,199,.65);">No saved styles yet. Visit the Gallery and tap the heart icon to bookmark your favourites.</p>
        <?php else: ?>
          <div class="gallery-grid" style="grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:10px;">
            <?php foreach ($bookmarks as $bm): ?>
              <div class="gallery-item" style="height:160px;aspect-ratio:1/1;" onclick="openLightboxFromProfile(<?php echo $bm['bookmark_id']; ?>)">
                <img src="<?php echo htmlspecialchars($bm['image_url']); ?>" alt="<?php echo htmlspecialchars($bm['image_title'] ?? 'Saved style'); ?>" style="width:100%;height:100%;object-fit:cover;display:block;">
                <div class="gallery-label" style="opacity:1;"><?php echo htmlspecialchars($bm['image_title'] ?? 'Saved'); ?></div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

    </div>
  </section>

  <footer>
    <div class="footer-logo">SS15 <span>Hair Salon</span></div>
    <div class="footer-copy">© 2025 SS15 Hair Salon · My Profile</div>
  </footer>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Simple helper to open a bookmarked image in lightbox (reuses existing lightbox if present)
function openLightboxFromProfile(bookmarkId) {
  // Build a temporary gallery from bookmarks and open lightbox
  const imgs = <?php echo json_encode(array_column($bookmarks, 'image_url')); ?>;
  const idx = <?php echo json_encode(array_column($bookmarks, 'bookmark_id')); ?>.indexOf(bookmarkId);
  if (idx < 0) return;
  window.galleryImages = imgs;
  window.currentIndex = idx;
  const lightbox = document.getElementById('lightbox');
  if (!lightbox) return;
  const imgEl = document.getElementById('lightbox-img');
  const counter = document.getElementById('lightbox-counter');
  if (imgEl) imgEl.src = imgs[idx];
  if (counter) counter.textContent = (idx + 1) + ' / ' + imgs.length;
  lightbox.hidden = false;
  lightbox.classList.add('active');
  document.body.style.overflow = 'hidden';
}
</script>

<?php include 'includes/footer.php'; ?>
