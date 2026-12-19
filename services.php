<?php
$pageTitle = 'Services | SS15 Hair Salon';
$currentPage = 'services';
require_once 'includes/service_catalog.php';
include 'includes/header.php';

$catalog = ss15ServiceCatalog();
$categories = ss15ServiceCategories();
$categoryNotes = ss15ServiceCategoryNotes();
?>

<!-- ══════════ SERVICES ══════════ -->
<div class="page active" id="page-services">
  <div class="page-hero">
    <img src="https://www.image2url.com/r2/default/images/1781774995404-ba8cd4f8-841d-4a04-8961-cb926045355b.jpeg">
    <div class="page-hero-overlay"></div>
    <div class="page-hero-content">
      <p>What We Offer</p>
      <h1>Our <em>Services</em></h1>
    </div>
  </div>

  <div class="services-page-wrap">
    <div class="services-inner">
      <div class="services-intro">
        <h2>Transparent <em>Pricing</em></h2>
        <p style="margin-top:12px;">No hidden costs · Professional results every time</p>
      </div>

      <?php foreach ($categories as $category): ?>
        <div class="service-category">
          <div class="cat-header">
            <div class="cat-line"></div>
            <h3 class="cat-title"><?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?></h3>
            <div class="cat-line"></div>
          </div>
          <table class="price-table">
            <thead>
              <tr>
                <th style="text-align:left;padding:17px 14px;color:var(--gold);font-size:.65rem;letter-spacing:.15em;text-transform:uppercase;">Service</th>
                <th style="text-align:right;padding:17px 14px;color:var(--gold);font-size:.65rem;letter-spacing:.15em;text-transform:uppercase;">Price</th>
                <th style="text-align:right;padding:17px 14px;color:var(--gold);font-size:.65rem;letter-spacing:.15em;text-transform:uppercase;">Points</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($catalog as $serviceKey => $serviceMeta): ?>
                <?php if ($serviceMeta['category'] !== $category) continue; ?>
                <tr>
                  <td class="svc-name"><?php echo htmlspecialchars($serviceMeta['label'], ENT_QUOTES, 'UTF-8'); ?></td>
                  <td class="svc-price"><?php echo htmlspecialchars($serviceMeta['price'], ENT_QUOTES, 'UTF-8'); ?></td>
                  <td class="svc-price"><?php echo ss15PointsForService($serviceKey); ?> pts</td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <p class="price-note"><?php echo htmlspecialchars($categoryNotes[$category] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
      <?php endforeach; ?>

      <p class="price-note" style="margin-top:24px;letter-spacing:.08em;">
        Loyalty points: 1 point per RM10 of the minimum price, awarded after the appointment is marked Completed.
      </p>
    </div>
  </div>

  <!-- Book CTA -->
  <div class="appt-section">
    <h2>Ready for Your <em>Makeover?</em></h2>
    <p>Drop us a message and we'll get you booked in</p>
    <div class="appt-actions">
      <a class="btn btn-solid" href="https://wa.me/60189692726" target="_blank">WhatsApp: 018-969 2726</a>
      <a class="btn" href="contact.php">View Location</a>
    </div>
  </div>

  <footer>
    <div class="footer-logo">SS15 <span>Hair Salon</span></div>
    <div class="footer-copy">© 2025 SS15 Hair Salon · All rights reserved</div>
  </footer>
</div>

<?php include 'includes/footer.php'; ?>
