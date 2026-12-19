<?php
if (!isset($pageTitle)) { $pageTitle = 'SS15 Hair Salon'; }
if (!isset($currentPage)) { $currentPage = ''; }
function activeNav($page, $currentPage) {
  return $page === $currentPage ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title><?php echo htmlspecialchars($pageTitle); ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;0,600;1,300;1,400&family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="css/style.css?v=11"/>
</head>
<body>

<!-- NAVBAR -->
<nav id="navbar">
  <a class="nav-logo" href="index.php">SS15 <span>Hair Salon</span></a>
  <ul class="nav-links">
    <li><a href="index.php" class="<?php echo activeNav('home', $currentPage); ?>">Home</a></li>
    <li><a href="about.php" class="<?php echo activeNav('about', $currentPage); ?>">About Us</a></li>
    <li><a href="services.php" class="<?php echo activeNav('services', $currentPage); ?>">Services</a></li>
    <li><a href="gallery.php" class="<?php echo activeNav('gallery', $currentPage); ?>">Gallery</a></li>
    <li><a href="promotions.php" class="<?php echo activeNav('promotions', $currentPage); ?>">Promotions</a></li>
    <li><a href="contact.php" class="<?php echo activeNav('contact', $currentPage); ?>">Contact Us</a></li>
  </ul>
  <button class="hamburger" type="button" onclick="toggleMenu()" aria-label="Open menu">
    <span></span><span></span><span></span>
  </button>

  <?php require_once 'includes/customer_auth.php'; ?>
  <div class="nav-auth">
    <?php if (isCustomerLoggedIn()): ?>
      <a class="btn nav-btn" href="profile.php">My Profile</a>
      <a class="btn btn-solid nav-btn" href="customer_logout.php">Logout</a>
    <?php else: ?>
      <a class="btn nav-btn" href="customer_login.php">Login</a>
      <a class="btn btn-solid nav-btn" href="customer_register.php">Register</a>
    <?php endif; ?>
  </div>
</nav>

<!-- MOBILE MENU -->
<div class="mobile-menu" id="mobileMenu">
  <a href="index.php">Home</a>
  <a href="about.php">About Us</a>
  <a href="services.php">Services</a>
  <a href="gallery.php">Gallery</a>
  <a href="contact.php">Contact Us</a>
</div>
