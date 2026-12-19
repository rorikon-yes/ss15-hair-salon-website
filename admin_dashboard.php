<?php
$pageTitle = 'Admin Dashboard | SS15 Hair Salon';
$currentPage = 'admin';
date_default_timezone_set('Asia/Kuala_Lumpur');
require 'includes/db_connect.php';
require 'includes/auth.php';
requireAdminLogin();
include 'includes/header.php';

$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$dateFilter = trim($_GET['date'] ?? '');

$where = [];
$params = [];
$types = '';

if ($search !== '') {
    $where[] = "(c.customer_name LIKE ? OR c.email LIKE ? OR c.contact LIKE ?)";
    $like = "%{$search}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'sss';
}
if ($statusFilter !== '') {
    $where[] = "a.status = ?";
    $params[] = $statusFilter;
    $types .= 's';
}
if ($dateFilter !== '') {
    $where[] = "a.appointment_date = ?";
    $params[] = $dateFilter;
    $types .= 's';
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$sql = "SELECT a.*, c.customer_name, c.email, c.contact, c.email_verified, c.email_verified_at
        FROM appointments a
        JOIN customers c ON a.customer_id = c.customer_id
        {$whereSql}
        ORDER BY a.appointment_date DESC, a.appointment_time DESC, a.created_at DESC";
$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$total = $conn->query("SELECT COUNT(*) AS total FROM appointments")->fetch_assoc()['total'] ?? 0;
$pendingVerify = $conn->query("SELECT COUNT(*) AS total FROM appointments WHERE status = 'Pending Email Verification'")->fetch_assoc()['total'] ?? 0;
$pending = $conn->query("SELECT COUNT(*) AS total FROM appointments WHERE status = 'Pending'")->fetch_assoc()['total'] ?? 0;
$confirmed = $conn->query("SELECT COUNT(*) AS total FROM appointments WHERE status = 'Confirmed'")->fetch_assoc()['total'] ?? 0;
$today = $conn->query("SELECT COUNT(*) AS total FROM appointments WHERE appointment_date = CURDATE()")->fetch_assoc()['total'] ?? 0;

$statusLabels = [];
$statusData = [];
$statusRes = $conn->query("SELECT status, COUNT(*) AS total FROM appointments GROUP BY status ORDER BY status");
while ($statusRes && $row = $statusRes->fetch_assoc()) {
    $statusLabels[] = $row['status'];
    $statusData[] = (int)$row['total'];
}

$dateLabels = [];
$dateData = [];
$dateRes = $conn->query("SELECT appointment_date, COUNT(*) AS total FROM appointments GROUP BY appointment_date ORDER BY appointment_date DESC LIMIT 7");
$tempDates = [];
while ($dateRes && $row = $dateRes->fetch_assoc()) $tempDates[] = $row;
$tempDates = array_reverse($tempDates);
foreach ($tempDates as $row) {
    $dateLabels[] = $row['appointment_date'];
    $dateData[] = (int)$row['total'];
}

$schedule = [];
$localNow = date('Y-m-d H:i:s'); $localToday = date('Y-m-d');
$upcomingStmt = $conn->prepare("SELECT a.appointment_id,a.appointment_date,a.appointment_time,a.service_type,a.status,c.customer_name FROM appointments a JOIN customers c ON c.customer_id=a.customer_id WHERE a.status IN ('Pending Email Verification','Pending','Confirmed') AND CONCAT(a.appointment_date,' ',a.appointment_time)>=? ORDER BY a.appointment_date,a.appointment_time LIMIT 8");
$upcomingStmt->bind_param('s',$localNow); $upcomingStmt->execute(); $upcomingResult=$upcomingStmt->get_result(); while($x=$upcomingResult->fetch_assoc()) $schedule[]=$x; $upcomingStmt->close();
$todayStmt=$conn->prepare("SELECT a.appointment_id,a.appointment_time,a.service_type,a.status,c.customer_name FROM appointments a JOIN customers c ON c.customer_id=a.customer_id WHERE a.appointment_date=? AND a.status <> 'Cancelled' ORDER BY a.appointment_time");
$todayStmt->bind_param('s',$localToday);$todayStmt->execute();$todayRows=$todayStmt->get_result()->fetch_all(MYSQLI_ASSOC);$todayStmt->close();
$pendingRequests = (int)($conn->query("SELECT COUNT(*) AS n FROM appointment_change_requests WHERE status='Pending'")->fetch_assoc()['n'] ?? 0);
$statuses = ['Pending Email Verification', 'Pending', 'Confirmed', 'Completed', 'Cancelled'];
?>

<div class="page active" id="page-admin">
  <div class="page-hero">
    <div class="page-hero-overlay"></div>
    <div class="page-hero-content">
      <p>Admin Panel</p>
      <h1>Appointment <em>Dashboard</em></h1>
    </div>
  </div>

  <section class="admin-section">
    <div class="admin-wrap">
      <div class="admin-topbar">
        <div>
          <p class="section-label" style="margin-bottom:10px;">SS15 Hair Salon</p>
          <h2 class="section-title" style="margin-bottom:0;">Booking <em>Management</em></h2>
        </div>
        <div class="admin-actions-top">
          <a class="btn" href="index.php">Back to Website</a>
          <a class="btn" href="analytics.php">Analytics</a>
          <a class="btn" href="admin_promotions.php">Manage Promotions</a>
          <a class="btn" href="admin_requests.php">Change Requests (<?php echo $pendingRequests; ?>)</a>
          <a class="btn" href="migrate_loyalty_points.php">Loyalty Migration</a>
          <a class="btn" href="analytics.php">Export CSV with date range</a>
          <a class="btn btn-solid" href="admin_logout.php">Logout</a>
        </div>
      </div>

      <?php if (isset($_GET['promotion_updated'])): ?><div class="admin-alert success">Promotion eligibility updated. Previously awarded points remain unchanged.</div><?php endif; ?>
      <?php if (isset($_GET['updated'])): ?>
        <div class="admin-alert success">
          Status updated successfully.
          <?php if (isset($_GET['points_awarded'])): ?><?php echo (int)$_GET['points_awarded']; ?> loyalty points awarded.<?php endif; ?>
          <?php if (isset($_GET['points_revoked'])): ?><?php echo (int)$_GET['points_revoked']; ?> loyalty points reversed.<?php endif; ?>
          <?php echo htmlspecialchars($_GET['email_notice'] ?? ''); ?>
        </div>
      <?php endif; ?>
      <?php if (isset($_GET['deleted'])): ?>
        <div class="admin-alert success">
          Appointment deleted successfully.
          <?php if (isset($_GET['points_revoked'])): ?><?php echo (int)$_GET['points_revoked']; ?> loyalty points reversed.<?php endif; ?>
        </div>
      <?php endif; ?>
      <?php if (isset($_GET['error'])): ?><div class="admin-alert error"><?php echo htmlspecialchars($_GET['error']); ?></div><?php endif; ?>

      <div class="admin-stats-grid">
        <div class="admin-stat-card"><span>Total</span><strong><?php echo htmlspecialchars($total); ?></strong></div>
        <div class="admin-stat-card"><span>Email Verify</span><strong><?php echo htmlspecialchars($pendingVerify); ?></strong></div>
        <div class="admin-stat-card"><span>Pending</span><strong><?php echo htmlspecialchars($pending); ?></strong></div>
        <div class="admin-stat-card"><span>Confirmed</span><strong><?php echo htmlspecialchars($confirmed); ?></strong></div>
      </div>

      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:18px;margin:24px 0;color:var(--text)">
        <div style="background:var(--dark2);padding:22px"><p class="section-label">Today's schedule · <?php echo htmlspecialchars($localToday); ?></p>
          <?php if (!$todayRows): ?><p>No appointments today.</p><?php endif; ?>
          <?php foreach ($todayRows as $a): ?><p style="margin:8px 0"><?php echo htmlspecialchars(substr($a['appointment_time'],0,5).' · '.$a['customer_name'].' · '.$a['status']); ?> (#<?php echo (int)$a['appointment_id']; ?>)</p><?php endforeach; ?>
        </div>
        <div style="background:var(--dark2);padding:22px"><p class="section-label">Upcoming appointments</p>
          <?php if (!$schedule): ?><p>No upcoming appointments.</p><?php endif; ?>
          <?php foreach ($schedule as $a): ?><p style="margin:8px 0"><?php echo htmlspecialchars($a['appointment_date'].' '.substr($a['appointment_time'],0,5).' · '.$a['customer_name'].' · '.$a['status']); ?></p><?php endforeach; ?>
        </div>
      </div>
      <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px"><a class="btn" href="admin_dashboard.php?status=Pending">Pending bookings</a><a class="btn" href="admin_dashboard.php?status=Pending+Email+Verification">Pending email verification</a><a class="btn" href="admin_requests.php">Pending change requests (<?php echo $pendingRequests; ?>)</a></div>
      <div class="admin-chart-grid" style="display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:28px;">
        <div style="background:var(--dark2);border:1px solid rgba(201,169,110,.12);padding:22px;min-height:320px;">
          <p class="section-label">Status Graph</p>
          <canvas id="statusChart"></canvas>
        </div>
        <div style="background:var(--dark2);border:1px solid rgba(201,169,110,.12);padding:22px;min-height:320px;">
          <p class="section-label">Appointments by Date</p>
          <canvas id="dateChart"></canvas>
        </div>
      </div>

      <form class="admin-filter" method="GET" action="admin_dashboard.php">
        <input type="text" name="search" placeholder="Search name, email or contact" value="<?php echo htmlspecialchars($search); ?>">
        <select name="status">
          <option value="">All Status</option>
          <?php foreach ($statuses as $status): ?>
            <option value="<?php echo $status; ?>" <?php echo $statusFilter === $status ? 'selected' : ''; ?>><?php echo $status; ?></option>
          <?php endforeach; ?>
        </select>
        <input type="date" name="date" value="<?php echo htmlspecialchars($dateFilter); ?>">
        <button type="submit" class="admin-btn">Filter</button>
        <a class="admin-btn ghost" href="admin_dashboard.php">Reset</a>
      </form>

      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead>
            <tr>
              <th>ID</th><th>Customer</th><th>Email</th><th>Verified</th><th>Contact</th><th>Date</th><th>Time</th><th>Message</th><th>Status</th><th>Pts</th><th>Created</th><th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
              <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                  <td>#<?php echo htmlspecialchars($row['appointment_id']); ?></td>
                  <td><?php echo htmlspecialchars($row['customer_name']); ?></td>
                  <td><?php echo htmlspecialchars($row['email']); ?></td>
                  <td><?php echo $row['email_verified'] ? '<span class="status-pill status-completed">Yes</span>' : '<span class="status-pill status-pending">No</span>'; ?></td>
                  <td><?php echo htmlspecialchars($row['contact']); ?></td>
                  <td><?php echo htmlspecialchars($row['appointment_date']); ?></td>
                  <td><?php echo htmlspecialchars(substr($row['appointment_time'], 0, 5)); ?></td>
                  <td class="admin-message"><?php echo htmlspecialchars($row['message'] ?: '-'); ?><?php if (!empty($row['is_promotion'])): ?><br><strong>Promotion · no future points</strong><?php endif; ?><?php if (!empty($row['promotion_title'])): ?><br><strong>Promotion requested: <?php echo htmlspecialchars($row['promotion_title']); ?></strong><?php endif; ?><?php if (!empty($row['reward_title'])): ?><br><strong>Reward: <?php echo htmlspecialchars($row['reward_title']); ?> (<?php echo (int)$row['reward_points']; ?> pts)</strong><?php endif; ?></td>
                  <td><span class="status-pill status-<?php echo strtolower(str_replace(' ', '-', htmlspecialchars($row['status']))); ?>"><?php echo htmlspecialchars($row['status']); ?></span></td>
                  <td><?php $points = (int)($row['loyalty_points_awarded'] ?? 0); echo $points > 0 ? '+' . $points : '—'; ?></td>
                  <td><?php echo htmlspecialchars($row['created_at']); ?></td>
                  <td>
                    <form class="admin-inline-form" method="POST" action="admin_update_status.php">
                      <?php echo csrfField(); ?>
                      <input type="hidden" name="appointment_id" value="<?php echo htmlspecialchars($row['appointment_id']); ?>">
                      <select name="status">
                        <?php foreach ($statuses as $status): ?>
                          <option value="<?php echo $status; ?>" <?php echo $row['status'] === $status ? 'selected' : ''; ?>><?php echo $status; ?></option>
                        <?php endforeach; ?>
                      </select>
                      <button type="submit">Update</button>
                    </form>
                    <form class="admin-inline-form" method="POST" action="admin_mark_promotion.php">
                      <?php echo csrfField(); ?><input type="hidden" name="appointment_id" value="<?php echo (int)$row['appointment_id']; ?>">
                      <input type="hidden" name="is_promotion" value="<?php echo !empty($row['is_promotion']) ? '0' : '1'; ?>">
                      <button type="submit"><?php echo !empty($row['is_promotion']) ? 'Unmark promotion' : 'Mark as promotion'; ?></button>
                    </form>
                    <form class="admin-inline-form" method="POST" action="admin_delete_appointment.php" onsubmit="return confirm('Delete this appointment?');">
                      <?php echo csrfField(); ?>
                      <input type="hidden" name="appointment_id" value="<?php echo htmlspecialchars($row['appointment_id']); ?>">
                      <button type="submit" class="danger">Delete</button>
                    </form>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr><td colspan="12" class="empty-row">No appointments found.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>

  <footer>
    <div class="footer-logo">SS15 <span>Hair Salon</span></div>
    <div class="footer-copy">© 2025 SS15 Hair Salon · Admin Dashboard</div>
  </footer>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const chartGold = '#c9a96e';
const chartText = '#d4cfc7';
const statusLabels = <?php echo json_encode($statusLabels); ?>;
const statusData = <?php echo json_encode($statusData); ?>;
const dateLabels = <?php echo json_encode($dateLabels); ?>;
const dateData = <?php echo json_encode($dateData); ?>;

new Chart(document.getElementById('statusChart'), {
  type: 'bar',
  data: { labels: statusLabels, datasets: [{ label: 'Appointments', data: statusData, backgroundColor: ['#c9a96e', '#8bd3ff', '#9ce0a7', '#ffcf7d', '#ff9d9d'] }] },
  options: {
    scales: { x: { ticks: { color: chartText } }, y: { ticks: { color: chartText }, beginAtZero: true } },
    plugins: { legend: { display: false }, title: { display: false } }
  }
});

new Chart(document.getElementById('dateChart'), {
  type: 'bar',
  data: { labels: dateLabels, datasets: [{ label: 'Appointments', data: dateData, backgroundColor: chartGold }] },
  options: { scales: { x: { ticks: { color: chartText } }, y: { ticks: { color: chartText }, beginAtZero: true } }, plugins: { legend: { labels: { color: chartText } } } }
});
</script>

<?php
$stmt->close();
$conn->close();
include 'includes/footer.php';
?>