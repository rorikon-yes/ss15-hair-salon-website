<?php
$pageTitle = 'Gallery | SS15 Hair Salon';
$currentPage = 'gallery';
require 'includes/db_connect.php';
require_once 'includes/auth.php';
require_once 'includes/customer_auth.php';
if (isCustomerLoggedIn()) validateCustomerSession();
include 'includes/header.php';

// Fetch customer bookmarks if logged in
$bookmarkedUrls = [];
if (isCustomerLoggedIn() && empty($_SESSION['customer_must_change_password'])) {
    $cid = currentCustomerId();
    $stmt = $conn->prepare("SELECT image_url FROM gallery_bookmarks WHERE customer_id = ?");
    $stmt->bind_param('i', $cid);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $bookmarkedUrls[] = $row['image_url'];
    }
    $stmt->close();
}
$conn->close();

// Gallery images — replace URLs with your own local photos as needed
// Place images in: C:\xampp\htdocs\ss15_rad_project\images\
$galleryImages = [
    ['url' => 'images/gallery1.jpg', 'title' => 'Gallery Style 1', 'color' => '#1e1e1e', 'emoji' => '✂'],
    ['url' => 'images/gallery2.jpg', 'title' => 'Gallery Style 2', 'color' => '#252525', 'emoji' => '💇'],
    ['url' => 'images/gallery3.jpg', 'title' => 'Gallery Style 3', 'color' => '#1e1e1e', 'emoji' => '✨'],
    ['url' => 'images/gallery4.jpg', 'title' => 'Gallery Style 4', 'color' => '#252525', 'emoji' => '🎨'],
    ['url' => 'images/gallery5.jpg', 'title' => 'Gallery Style 5', 'color' => '#1e1e1e', 'emoji' => '💇‍♀️'],
    ['url' => 'images/gallery6.jpg', 'title' => 'Gallery Style 6', 'color' => '#252525', 'emoji' => '💇‍♂️'],
    ['url' => 'images/gallery7.jpg', 'title' => 'Gallery Style 7', 'color' => '#1e1e1e', 'emoji' => '💇‍♀️'],
    ['url' => 'images/gallery8.jpg', 'title' => 'Gallery Style 8', 'color' => '#252525', 'emoji' => '✂'],
];
?>

<!-- ══════════ GALLERY ══════════ -->

<div class="page active" id="page-gallery">
  <div class="page-hero">
    <img src="images/hero-gallery.jpg" alt="Gallery Hero" class="hero-img" onerror="this.style.display='none'; this.parentElement.style.background='linear-gradient(135deg,#161616,#1e1e1e)'; this.parentElement.innerHTML+='<div style=display:flex;align-items:center;justify-content:center;font-size:3rem;>💈</div>';" />
    <div class="page-hero-overlay"></div>
    <div class="page-hero-content">
      <p>Our Work</p>
      <h1>The <em>Gallery</em></h1>
    </div>
  </div>

  <div class="gallery-grid">
    <?php foreach ($galleryImages as $index => $img): ?>
      <?php $isBookmarked = in_array($img['url'], $bookmarkedUrls) ? ' filled' : ''; ?>
      <div class="gallery-item" onclick="openLightbox(<?php echo $index; ?>)"
           style="background:linear-gradient(135deg,<?php echo $img['color']; ?>,#252525);">
        <img src="<?php echo $img['url']; ?>" alt="<?php echo htmlspecialchars($img['title']); ?>" class="gallery-img" />
        <div class="gallery-placeholder">
          <span style="font-size:0.72rem;letter-spacing:0.2em;text-transform:uppercase;color:#c9a96e;"><?php echo htmlspecialchars($img['emoji']); ?> <?php echo htmlspecialchars($img['title']); ?></span>
        </div>
        <button class="gallery-heart<?php echo $isBookmarked; ?>" data-url="<?php echo $img['url']; ?>" data-title="<?php echo htmlspecialchars($img['title']); ?>" onclick="toggleBookmark(this, event)" aria-label="Bookmark style">&#10084;</button>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Lightbox Overlay: hidden until a gallery image is clicked -->
  <div class="lightbox-overlay" id="lightbox" hidden onclick="closeLightboxOnBg(event)">
    <div class="lightbox-wrapper">
      <button class="lightbox-arrow prev" type="button" aria-label="Previous image" onclick="shiftImage(-1); event.stopPropagation();">&#8592;</button>
      <div class="lightbox-inner" onclick="event.stopPropagation();">
        <button class="lightbox-close" type="button" aria-label="Close gallery preview" onclick="closeLightbox()">&#10005;</button>
        <img id="lightbox-img" src="" alt="Gallery preview" />
        <div class="lightbox-counter" id="lightbox-counter"></div>
      </div>
      <button class="lightbox-arrow next" type="button" aria-label="Next image" onclick="shiftImage(1); event.stopPropagation();">&#8594;</button>
    </div>
  </div>

  <footer>
    <div class="footer-logo">SS15 <span>Hair Salon</span></div>
    <div class="footer-copy">© 2025 SS15 Hair Salon · All rights reserved</div>
  </footer>
</div>

<?php include 'includes/footer.php'; ?>

<script>
// Toggle bookmark for a gallery image (requires login)
async function toggleBookmark(btn, event) {
  event.stopPropagation();
  const url = btn.getAttribute('data-url');
  const title = btn.getAttribute('data-title');

  try {
    const response = await fetch('toggle_bookmark.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({ image_url: url, image_title: title, csrf_token: <?php echo json_encode(csrfToken()); ?> })
    });
    const result = await response.json();

    if (result.success) {
      btn.classList.toggle('filled');
      const original = btn.textContent;
      btn.textContent = result.action === 'added' ? '❤' : '♡';
      btn.style.color = result.action === 'added' ? '#ff9d9d' : '';
      setTimeout(() => { btn.textContent = original; }, 700);
    } else {
      if (result.message && result.message.toLowerCase().includes('login')) {
        if (confirm('Please log in to save styles to your profile.')) {
          window.location.href = 'customer_login.php';
        }
      } else {
        alert(result.message || 'Could not update bookmark.');
      }
    }
  } catch (err) {
    alert('Error updating bookmark.');
  }
}

// If an image fails to load, hide it so the placeholder shows through
document.querySelectorAll('.gallery-img').forEach(img => {
  img.onerror = function() {
    this.style.display = 'none';
  };
});
</script>
