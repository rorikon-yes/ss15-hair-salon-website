<?php
$pageTitle = 'Analytics | SS15 Hair Salon';
$currentPage = 'admin';
require 'includes/db_connect.php';
require 'includes/auth.php';
requireAdminLogin();
include 'includes/header.php';

$statusLabels = [];
$statusData = [];
$statusRes = $conn->query("SELECT status, COUNT(*) AS total FROM appointments GROUP BY status ORDER BY status");
while ($statusRes && $row = $statusRes->fetch_assoc()) {
    $statusLabels[] = $row['status'];
    $statusData[] = (int)$row['total'];
}

$dateLabels = [];
$dateData = [];
$dateRes = $conn->query("SELECT appointment_date, COUNT(*) AS total FROM appointments GROUP BY appointment_date ORDER BY appointment_date DESC LIMIT 14");
$tempDates = [];
while ($dateRes && $row = $dateRes->fetch_assoc()) $tempDates[] = $row;
$tempDates = array_reverse($tempDates);
foreach ($tempDates as $row) {
    $dateLabels[] = $row['appointment_date'];
    $dateData[] = (int)$row['total'];
}

$emailLabels = [];
$emailData = [];
$emailRes = $conn->query("SELECT email_type, COUNT(*) AS total FROM email_logs WHERE status = 'sent' GROUP BY email_type ORDER BY email_type");
while ($emailRes && $row = $emailRes->fetch_assoc()) {
    $emailLabels[] = $row['email_type'];
    $emailData[] = (int)$row['total'];
}

$hourLabels = [];
$hourData = [];
$hourRes = $conn->query("SELECT DATE_FORMAT(appointment_time, '%H:%i') AS slot_time, COUNT(*) AS total FROM appointments GROUP BY appointment_time ORDER BY appointment_time");
while ($hourRes && $row = $hourRes->fetch_assoc()) {
    $hourLabels[] = $row['slot_time'];
    $hourData[] = (int)$row['total'];
}

$totalAppointments = $conn->query("SELECT COUNT(*) AS total FROM appointments")->fetch_assoc()['total'] ?? 0;
$verifiedCustomers = $conn->query("SELECT COUNT(*) AS total FROM customers WHERE email_verified = 1")->fetch_assoc()['total'] ?? 0;
$totalCustomers = $conn->query("SELECT COUNT(*) AS total FROM customers")->fetch_assoc()['total'] ?? 0;
$failedEmails = $conn->query("SELECT COUNT(*) AS total FROM email_logs WHERE status = 'failed'")->fetch_assoc()['total'] ?? 0;

?>

<div class="page active" id="page-analytics">
  <div class="page-hero">
    <div class="page-hero-overlay"></div>
    <div class="page-hero-content">
      <p>Admin</p>
      <h1>Booking <em>Analytics</em></h1>
    </div>
  </div>

  <section style="padding:90px 32px;background:var(--dark);">
    <div style="max-width:1100px;margin:0 auto 24px;display:flex;gap:12px;justify-content:flex-end;flex-wrap:wrap;">
      <a class="btn" href="admin_dashboard.php">Back to Dashboard</a>
      <a class="btn" href="export_appointments_csv.php">Export Appointments</a>
      <a class="btn" href="export_email_logs_csv.php">Export Email Logs</a>
      <a class="btn btn-solid" href="admin_logout.php">Logout</a>
    </div>
    <div style="max-width:1100px;margin:0 auto 24px;padding:20px;background:var(--dark2);">
      <p class="section-label">Export by date range</p>
      <p style="color:var(--text);font-size:.75rem;margin-bottom:12px;">Both dates are inclusive. Leave either blank for an open-ended range.</p>
      <form method="get" action="export_appointments_csv.php" style="display:flex;gap:12px;flex-wrap:wrap;align-items:end;color:var(--text);">
        <label>From <input type="date" name="start_date"></label>
        <label>To <input type="date" name="end_date"></label>
        <button class="btn" type="submit">Export Appointments</button>
        <button class="btn" type="submit" formaction="export_email_logs_csv.php">Export Email Logs</button>
      </form>
    </div>
    <div class="admin-stats-grid" style="max-width:1100px;margin:0 auto 24px;">
      <div class="admin-stat-card"><span>Total Appointments</span><strong><?php echo htmlspecialchars($totalAppointments); ?></strong></div>
      <div class="admin-stat-card"><span>Total Customers</span><strong><?php echo htmlspecialchars($totalCustomers); ?></strong></div>
      <div class="admin-stat-card"><span>Verified Customers</span><strong><?php echo htmlspecialchars($verifiedCustomers); ?></strong></div>
      <div class="admin-stat-card"><span>Failed Emails</span><strong><?php echo htmlspecialchars($failedEmails); ?></strong></div>
    </div>

    <div style="max-width:1100px;margin:0 auto;display:grid;grid-template-columns:1fr 1fr;gap:22px;" class="admin-chart-grid">
      <div style="background:var(--dark2);border:1px solid rgba(201,169,110,.12);padding:26px;min-height:360px;">
        <p class="section-label">Appointment Status</p>
        <canvas id="statusChart"></canvas>
      </div>
      <div style="background:var(--dark2);border:1px solid rgba(201,169,110,.12);padding:26px;min-height:360px;">
        <p class="section-label">Appointments by Date</p>
        <canvas id="dateChart"></canvas>
      </div>
      <div style="background:var(--dark2);border:1px solid rgba(201,169,110,.12);padding:26px;min-height:360px;">
        <p class="section-label">Sent Email Types</p>
        <canvas id="emailChart"></canvas>
      </div>
      <div style="background:var(--dark2);border:1px solid rgba(201,169,110,.12);padding:26px;min-height:360px;">
        <p class="section-label">Popular Time Slots</p>
        <canvas id="hourChart"></canvas>
      </div>
    </div>
  </section>

  <footer>
    <div class="footer-logo">SS15 <span>Hair Salon</span></div>
    <div class="footer-copy">© 2025 SS15 Hair Salon · All rights reserved</div>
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
const emailLabels = <?php echo json_encode($emailLabels); ?>;
const emailData = <?php echo json_encode($emailData); ?>;
const hourLabels = <?php echo json_encode($hourLabels); ?>;
const hourData = <?php echo json_encode($hourData); ?>;

new Chart(document.getElementById('statusChart'), {
  type: 'bar',
  data: { labels: statusLabels, datasets: [{ label: 'Appointments', data: statusData, backgroundColor: ['#c9a96e', '#8bd3ff', '#9ce0a7', '#ffcf7d', '#ff9d9d'] }] },
  options: {
    scales: { x: { ticks: { color: chartText } }, y: { ticks: { color: chartText }, beginAtZero: true } },
    plugins: { legend: { display: false } }
  }
});
new Chart(document.getElementById('dateChart'), {
  type: 'line',
  data: { labels: dateLabels, datasets: [{ label: 'Appointments', data: dateData, borderColor: chartGold, backgroundColor: 'rgba(201,169,110,.16)', fill: true, tension: .35 }] },
  options: { scales: { x: { ticks: { color: chartText } }, y: { ticks: { color: chartText }, beginAtZero: true } }, plugins: { legend: { labels: { color: chartText } } } }
});
new Chart(document.getElementById('emailChart'), {
  type: 'bar',
  data: { labels: emailLabels, datasets: [{ label: 'Emails Sent', data: emailData, backgroundColor: chartGold }] },
  options: { scales: { x: { ticks: { color: chartText } }, y: { ticks: { color: chartText }, beginAtZero: true } }, plugins: { legend: { labels: { color: chartText } } } }
});
new Chart(document.getElementById('hourChart'), {
  type: 'bar',
  data: { labels: hourLabels, datasets: [{ label: 'Bookings', data: hourData, backgroundColor: '#8bd3ff' }] },
  options: { scales: { x: { ticks: { color: chartText } }, y: { ticks: { color: chartText }, beginAtZero: true } }, plugins: { legend: { labels: { color: chartText } } } }
});
</script>

<?php
$conn->close();
include 'includes/footer.php';
?>