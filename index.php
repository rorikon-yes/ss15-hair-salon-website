<?php
$pageTitle = 'SS15 Hair Salon';
$currentPage = 'home';
require_once 'includes/service_catalog.php';
require_once 'includes/auth.php';
include 'includes/header.php';
?>

<!-- ══════════ HOME ══════════ -->
<div class="page active" id="page-home">

  <section class="hero">
    <div class="hero-bg"></div>
    <div class="hero-overlay"></div>
    <div class="hero-content">
      <p class="hero-eyebrow">Jalan SS 15/4, Subang Jaya · Premium Hair Care</p>
      <h1 class="hero-title">Your Hair,<br>Your <em>Confidence</em></h1>
      <p class="hero-sub">Expert styling &amp; colour · Open daily 11AM – 8PM</p>
    </div>
    <div class="scroll-indicator">
      <div class="scroll-line"></div>
      <span>Scroll</span>
    </div>
  </section>

  <!-- About Strip -->
  <section class="about-strip">
    <div class="about-img">
      <img src="https://www.image2url.com/r2/default/images/1781702320439-f10a9c75-c653-42a8-95db-0961cbe41067.png">
    </div>
    <div class="about-text">
      <p class="section-label">Who We Are</p>
      <div class="gold-line"></div>
      <h2 class="section-title">Every Visit is a <em>Transformation</em></h2>
      <p class="section-body">
        Nestled on the first floor at 28, Jalan SS 15/4, Subang Jaya, our salon is a sanctuary dedicated to bringing out the best version of you.
        From precision haircuts to vibrant colour treatments and nourishing care, our skilled stylists combine technique with artistry — giving you results you'll love.
        Walk in as you are, leave as you've always wanted to be.
      </p>
      <a class="btn" href="about.php">Our Story</a>
    </div>
  </section>

  <!-- Experience Section -->
  <section class="video-section" style="background:url('https://www.image2url.com/r2/default/images/1781694434254-a0237c9b-7eca-413d-8b75-684b04d294a6.jpeg') center/cover no-repeat;">
    <div style="position:absolute;
         inset:0;
         background:rgba(13,13,13,0.72);">
    </div>
    <div class="video-content">
      <p class="section-label" style="margin-bottom:18px;">The SS15 Experience</p>
      <h2>Your beauty start from <em>Hair</em></h2>

    </div>
  </section>

  <!-- Hours -->
  <section class="hours-section">
    <div class="hours-img">
      <img src="https://www.image2url.com/r2/default/images/1781702179923-e7d23c79-371a-4866-9f84-92e29796e377.jpeg" alt="Salon" loading="lazy"/>
    </div>
    <div class="hours-text">
      <p class="section-label">Find Us</p>
      <div class="gold-line"></div>
      <h2 class="section-title">Opening <em>Hours</em></h2>
      <div class="hours-grid">
        <div class="hours-row">
          <span class="hours-day">Monday – Sunday</span>
          <span class="hours-time">11:00 AM – 8:00 PM</span>
        </div>
        <div class="hours-row">
          <span class="hours-day">Public Holidays</span>
          <span class="hours-time">Open as usual</span>
        </div>
      </div>
      <div style="margin-top:36px;">
        <p style="font-size:.62rem;letter-spacing:.3em;text-transform:uppercase;color:var(--gold);margin-bottom:12px;">Location</p>
        <p style="font-size:.82rem;line-height:1.85;color:var(--text);">28, Jalan SS 15/4<br>First Floor, SS15<br>47500 Subang Jaya, Selangor</p>
      </div>
      <div style="margin-top:28px;">
        <a class="btn" href="https://wa.me/60189692726" target="_blank">WhatsApp Us</a>
      </div>
    </div>
  </section>

  <!-- Services Preview -->
  <section style="background:var(--dark2);padding:100px 32px;text-align:center;">
    <p class="section-label" style="margin-bottom:18px;">What We Offer</p>
    <h2 class="section-title" style="margin-bottom:16px;">Our <em>Services</em></h2>
    <p style="font-size:.76rem;color:rgba(212,207,199,.6);letter-spacing:.14em;text-transform:uppercase;margin-bottom:60px;">Hair · Chemical · Treatment</p>
    <div class="services-preview-grid" style="max-width:900px;margin:0 auto 52px;">
      <div class="svc-card" style="background:var(--dark3);padding:48px 32px;transition:background .3s;" onmouseover="this.style.background='#222'" onmouseout="this.style.background='var(--dark3)'">
        <p style="font-size:2rem;margin-bottom:16px;">✄</p>
        <p style="font-family:'Cormorant Garamond',serif;font-size:1.35rem;color:var(--white);margin-bottom:10px;">Hair Services</p>
        <p style="font-size:.72rem;color:rgba(212,207,199,.56);line-height:1.8;">Cut · Wash &amp; Cut · Wash &amp; Blow</p>
  
      </div>
      <div class="svc-card" style="background:var(--dark3);padding:48px 32px;transition:background .3s;" onmouseover="this.style.background='#222'" onmouseout="this.style.background='var(--dark3)'">
        <p style="font-size:2rem;margin-bottom:16px;">🎨</p>
        <p style="font-family:'Cormorant Garamond',serif;font-size:1.35rem;color:var(--white);margin-bottom:10px;">Chemical Services</p>
        <p style="font-size:.72rem;color:rgba(212,207,199,.56);line-height:1.8;">Colour · Bleaching · Rebonding · Perm</p>
      
      </div>
      <div class="svc-card" style="background:var(--dark3);padding:48px 32px;transition:background .3s;" onmouseover="this.style.background='#222'" onmouseout="this.style.background='var(--dark3)'">
        <p style="font-size:2rem;margin-bottom:16px;">💆</p>
        <p style="font-family:'Cormorant Garamond',serif;font-size:1.35rem;color:var(--white);margin-bottom:10px;">Treatment</p>
        <p style="font-size:.72rem;color:rgba(212,207,199,.56);line-height:1.8;">Keratin · Hair · Scalp</p>
   
      </div>
    </div>
    <a class="btn btn-solid" href="services.php">View Full Price List</a>
  </section>

  <!-- Appointment Form -->
  <section class="appt-form-section" id="appointment">
    <div class="appt-form-inner">
      <div class="appt-form-header">
        <div class="appt-form-salon-name">SS15 Hair Salon</div>
        <div class="appt-form-salon-sub">28, Jalan SS 15/4 · First Floor · Subang Jaya</div>
        <div class="appt-form-divider">
          <div class="dl"></div>
          <span class="appt-form-title">Make Appointment</span>
          <div class="dl"></div>
        </div>
      </div>

      <div class="appt-form">
        <input type="hidden" id="booking-csrf" value="<?php echo htmlspecialchars(csrfToken(), ENT_QUOTES); ?>">
        <div class="form-row single">
          <div class="form-field" id="ff-name">
            <label>*Name</label>
            <input type="text" id="f-name" placeholder="Your full name" oninput="liveValidate('name')"/>
            <span class="err-msg" id="err-name">Name must contain alphabets and spaces only.</span>
          </div>
        </div>
        <div class="form-row">
          <div class="form-field" id="ff-email">
            <label>*Email</label>
            <input type="text" id="f-email" placeholder="your@email.com" oninput="liveValidate('email')"/>
            <span class="err-msg" id="err-email">Please enter a valid email (e.g. name@gmail.com).</span>
          </div>
          <div class="form-field" id="ff-contact">
            <label>*Contact</label>
            <input type="tel" id="f-contact" placeholder="01X-XXXX XXXX" oninput="liveValidate('contact')"/>
            <span class="err-msg" id="err-contact">Enter a valid MY number (e.g. 011-1234 5678 or +601112345678).</span>
          </div>
        </div>
        <div class="form-row">
          <div class="form-field" id="ff-date">
            <label>*Date</label>
            <input type="date" id="f-date" onchange="liveValidate('date')"/>
            <span class="err-msg" id="err-date">Please choose today or a future date.</span>
          </div>
          <div class="form-field" id="ff-service">
            <label>*Service</label>
            <select id="f-service" onchange="liveValidate('service')">
              <option value="">Select a service</option>
              <?php foreach (ss15ServiceCatalog() as $serviceKey => $serviceMeta): ?>
                <?php $servicePoints = ss15PointsForService($serviceKey); ?>
                <option value="<?php echo htmlspecialchars($serviceKey, ENT_QUOTES, 'UTF-8'); ?>"
                        data-duration="<?php echo (int)$serviceMeta['duration']; ?>"
                        data-min-price="<?php echo htmlspecialchars(ss15ServiceMinimumPrice($serviceKey), ENT_QUOTES, 'UTF-8'); ?>"
                        data-points="<?php echo $servicePoints; ?>">
                  <?php echo htmlspecialchars($serviceMeta['label'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo (int)$serviceMeta['duration']; ?> min)
                </option>
              <?php endforeach; ?>
            </select>
            <span class="err-msg" id="err-service">Please select a service.</span>
            <span id="service-points-preview" style="display:block;margin-top:6px;font-size:.62rem;color:rgba(201,169,110,.7);letter-spacing:.04em;">Earn 1 point per RM10 of the minimum service price. Points are added after completion.</span>
          </div>
        </div>
        <div class="form-row">
          <div class="form-field" id="ff-time">
            <label>*Time</label>
            <select id="f-time" onchange="liveValidate('time')">
              <option value="">Select a date and service first</option>
            </select>
            <span class="err-msg" id="err-time">Please select an available time slot. Slots already booked are unavailable.</span>
          </div>
        </div>
        <div class="form-row single">
          <div class="form-field">
            <label>Message <span>(optional)</span></label>
            <textarea id="f-msg" placeholder="E.g. service you're interested in, hair length, special requests..."></textarea>
          </div>
        </div>
        <div class="form-submit-wrap">
          <button class="form-submit" onclick="submitForm()">Submit</button>
        </div>
        <div class="form-success" id="formSuccess">
          <p>✦ &nbsp;Thank you! We'll confirm your appointment via WhatsApp shortly. &nbsp;✦</p>
        </div>
      </div>
    </div>
  </section>

  <!-- Footer -->
  <footer>
    <div class="footer-logo">SS15 <span>Hair Salon</span></div>
    
    <div class="footer-copy">© 2025 SS15 Hair Salon · All rights reserved</div>
  </footer>
</div>

<?php include 'includes/footer.php'; ?>
