<?php
$pageTitle = 'About Us | SS15 Hair Salon';
$currentPage = 'about';
include 'includes/header.php';
?>

<!-- ══════════ ABOUT ══════════ -->
<div class="page active" id="page-about">
  <div class="page-hero">
    
    <div class="page-hero-overlay"></div>
    <div class="page-hero-content">
      <p>Our Story</p>
      <h1>About <em>Us</em></h1>
    </div>
  </div>

  <section class="about-story">
    <div class="about-story-img">
      <img src="https://www.image2url.com/r2/default/images/1781702526509-f5c4e521-c29f-4c6b-a73b-bb2e38ca84e6.jpeg" alt="Inside the salon" loading="lazy"/>
    </div>
    <div class="about-story-text">
      <p class="section-label">Our Philosophy</p>
      <div class="gold-line"></div>
      <h2 class="section-title">Passion for <em>Hair.</em>Pride in Every <em>Cut.</em></h2>
      <p class="section-body">
        SS15 Hair Salon was born from a simple belief — every person deserves to feel great about their hair.
        Located at 28, Jalan SS 15/4 (First Floor), SS15 Subang Jaya, we've built a space where creativity, skill,
        and personalised care come together.
      </p>
      <p class="section-body">
        Our team of experienced stylists stays up-to-date with the latest trends and techniques, from precision haircuts
        to advanced chemical treatments. Whether it's your first visit or your fiftieth, we treat every client with the
        same dedication and attention to detail.
      </p>
      <p class="section-body">
        We are open daily from 11AM to 8PM — because great hair shouldn't have to wait for the weekend.
        Come in, relax, and let us take care of you.
      </p>
    </div>
  </section>

  <!-- Resting Lounge Section -->
  <section class="about-story" style="direction:rtl;">
    <div class="about-story-img" style="display:grid;grid-template-rows:1fr 1fr;gap:4px;direction:ltr;">
      <div style="overflow:hidden;"><img src="https://www.image2url.com/r2/default/images/1781704388213-3eae7984-6a36-4110-ae46-4e158533cd8f.jpeg" style="width:100%;height:100%;object-fit:cover;display:block;"/></div>
      <div style="overflow:hidden;"><img src="https://www.image2url.com/r2/default/images/1781704452403-311202e8-9e9e-4a40-a27d-1cbb0af4c559.jpeg" style="width:100%;height:100%;object-fit:cover;display:block;"/></div>
    </div>
    <div class="about-story-text" style="direction:ltr;">
      <p class="section-label">A Space to Unwind</p>
      <div class="gold-line"></div>
      <h2 class="section-title">Resting <em>Lounge</em></h2>
      <p class="section-body">
        Step into our dedicated resting lounge — a serene retreat designed for your comfort while you wait or simply take a moment for yourself. Sink into plush bean bag chairs or settle into our cosy sofa, all curated in calming neutral tones to ease your mind.
      </p>
      <p class="section-body">
        Enjoy a movie or your favourite content on our ceiling-mounted projector as you unwind. Whether you are waiting for your colour to develop or simply arriving early, our lounge ensures every moment at SS15 Hair Salon is a pleasure.
      </p>
    </div>
  </section>

  <!-- Values -->
  <section style="background:var(--dark2);padding:100px 32px;text-align:center;">
    <p class="section-label" style="margin-bottom:18px;">Why Choose Us</p>
    <h2 class="section-title" style="margin-bottom:60px;">Built on <em>Trust &amp; Skill</em></h2>
    <div class="values-grid" style="display:grid;grid-template-columns:repeat(3,1fr);gap:40px;max-width:860px;margin:0 auto;">
      <div>
        <p style="font-family:'Cormorant Garamond',serif;font-size:3rem;color:var(--gold);margin-bottom:14px;">✦</p>
        <p style="font-family:'Cormorant Garamond',serif;font-size:1.25rem;color:var(--white);margin-bottom:12px;">Expert Stylists</p>
        <p style="font-size:.73rem;color:rgba(212,207,199,.6);line-height:1.8;">Skilled professionals who listen, advise, and deliver results you love.</p>
      </div>
      <div>
        <p style="font-family:'Cormorant Garamond',serif;font-size:3rem;color:var(--gold);margin-bottom:14px;">✦</p>
        <p style="font-family:'Cormorant Garamond',serif;font-size:1.25rem;color:var(--white);margin-bottom:12px;">Quality Products</p>
        <p style="font-size:.73rem;color:rgba(212,207,199,.6);line-height:1.8;">We use professional-grade products to protect and enhance your hair.</p>
      </div>
      <div>
        <p style="font-family:'Cormorant Garamond',serif;font-size:3rem;color:var(--gold);margin-bottom:14px;">✦</p>
        <p style="font-family:'Cormorant Garamond',serif;font-size:1.25rem;color:var(--white);margin-bottom:12px;">Open Daily</p>
        <p style="font-size:.73rem;color:rgba(212,207,199,.6);line-height:1.8;">11AM to 8PM every day — we're here whenever you need us.</p>
      </div>
    </div>
  </section>

  <footer>
    <div class="footer-logo">SS15 <span>Hair Salon</span></div>
    <div class="footer-copy">© 2025 SS15 Hair Salon · All rights reserved</div>
  </footer>
</div>

<?php include 'includes/footer.php'; ?>
