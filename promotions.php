<?php
$pageTitle = 'Promotions | SS15 Hair Salon';
$currentPage = 'promotions';
require 'includes/db_connect.php';
date_default_timezone_set('Asia/Kuala_Lumpur');
require_once 'includes/customer_auth.php';
include 'includes/header.php';

$today = date('Y-m-d');
$sevenDaysLater = date('Y-m-d', strtotime('+7 days'));

$promos = [];
$stmt = $conn->query("SELECT * FROM promotions WHERE is_active = 1 AND (start_date IS NULL OR start_date <= '$today') AND (end_date IS NULL OR end_date >= '$today') ORDER BY start_date DESC, end_date ASC");
while ($row = $stmt->fetch_assoc()) {
    $promos[] = $row;
}
$stmt->close();

// Promos expiring within 7 days (for reminder display)
$expiringSoon = [];
foreach ($promos as $p) {
    if (!empty($p['end_date']) && $p['end_date'] <= $sevenDaysLater && $p['end_date'] >= $today) {
        $expiringSoon[] = $p;
    }
}
$conn->close();
?>

<div class="page active" id="page-promotions">
  <div class="page-hero">
    <div class="page-hero-overlay"></div>
    <div class="page-hero-content">
      <p>Promotions</p>
      <h1>Current <em>Deals</em></h1>
    </div>
  </div>

  <section style="padding:90px 32px;background:var(--dark);">
    <div style="max-width:1100px;margin:0 auto;">

      <!-- Expiring Soon Reminder -->
        <div style="background:var(--dark2);border:1px solid #ffcf7d;padding:26px;margin-bottom:32px;border-radius:6px;">
          <p class="section-label" style="color:#ffcf7d;">Expiring Soon</p>
          <h2 class="section-title" style="margin-bottom:14px;">Book before these <em>promotions end</em></h2>
          <p style="font-size:.78rem;color:rgba(212,207,199,.7);margin-bottom:16px;">Reminder: these promotions expire within 7 days. Book now to avoid missing out.</p>
          <?php if (empty($expiringSoon)): ?>
            <p style="font-size:.78rem;color:rgba(212,207,199,.7);">None</p>
          <?php else: ?>
          <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:14px;">
            <?php foreach ($expiringSoon as $p): ?>
              <div style="background:var(--dark3);border:1px solid #ffcf7d;padding:16px;border-radius:6px;text-align:center;">
                <img src="<?php echo htmlspecialchars($p['image_url']); ?>" alt="<?php echo htmlspecialchars($p['title']); ?>" style="width:100%;height:120px;object-fit:cover;border-radius:4px;margin-bottom:12px;">
                <strong style="color:var(--gold);"><?php echo htmlspecialchars($p['title']); ?></strong><br>
                <span style="font-size:.7rem;color:#ffcf7d;"><?php echo htmlspecialchars($p['discount']); ?></span><br>
                <span style="font-size:.68rem;color:rgba(212,207,199,.6);">Ends <?php echo htmlspecialchars($p['end_date']); ?></span><br>
                <span style="font-size:.68rem;color:var(--gold);">(This promotion is not eligible for loyalty points.)</span><br><br>
                <a class="btn" href="contact.php?promotion=<?php echo urlencode($p['title']); ?>#promotion-interest" style="font-size:.65rem;padding:8px 16px;">I'm Interested</a>
              </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>

      <!-- All Promotions -->
      <p class="section-label">All Promotions</p>
      <h2 class="section-title" style="margin-bottom:24px;">Active <em>Offers</em></h2>
      <?php if (empty($promos)): ?>
        <p style="font-size:.78rem;color:rgba(212,207,199,.65);">No active promotions at the moment.</p>
      <?php else: ?>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:20px;">
          <?php foreach ($promos as $p): ?>
            <div style="background:var(--dark2);border:1px solid rgba(201,169,110,.12);border-radius:6px;overflow:hidden;transition:transform .3s;">
              <img src="<?php echo htmlspecialchars($p['image_url']); ?>" alt="<?php echo htmlspecialchars($p['title']); ?>" style="width:100%;height:360px;object-fit:contain;background:#171717;display:block;">
              <div style="padding:18px;">
                <strong style="color:var(--white);font-size:.9rem;"><?php echo htmlspecialchars($p['title']); ?></strong><br>
                <span style="font-size:.7rem;color:var(--gold);font-weight:bold;"><?php echo htmlspecialchars($p['discount']); ?></span>
                <p style="font-size:.72rem;color:rgba(212,207,199,.65);margin-top:10px;line-height:1.6;"><?php echo htmlspecialchars($p['description']); ?> <span style="color:var(--gold);">(This promotion is not eligible for loyalty points.)</span></p>
                <div style="margin-top:14px;font-size:.68rem;color:rgba(212,207,199,.55);">
                  <?php if (!empty($p['end_date'])): ?>
                    <?php echo !empty($p['start_date']) ? htmlspecialchars($p['start_date']) . ' → ' : 'Ends '; ?><?php echo htmlspecialchars($p['end_date']); ?>
                  <?php else: ?>
                    No expiry date specified
                  <?php endif; ?>
                </div>
                <div style="margin-top:16px;display:flex;gap:8px;">
                  <a class="btn" href="contact.php?promotion=<?php echo urlencode($p['title']); ?>#promotion-interest" style="flex:1;font-size:.62rem;padding:10px;text-align:center;">I'm Interested</a>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    </div>
  </section>

  <footer>
    <div class="footer-logo">SS15 <span>Hair Salon</span></div>
    <div class="footer-copy">© 2025 SS15 Hair Salon · Promotions</div>
  </footer>
</div>

<?php include 'includes/footer.php'; ?>
