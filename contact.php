<?php
$pageTitle = 'Contact Us | SS15 Hair Salon';
$currentPage = 'contact';
require_once 'includes/customer_auth.php';
$interest = is_string($_GET['promotion'] ?? null) ? substr(trim($_GET['promotion']), 0, 150) : '';
include 'includes/header.php';
?>

<!-- ══════════ CONTACT ══════════ -->
<div class="page active" id="page-contact">
  <section class="contact-section">
    <div class="contact-map">
      <iframe
        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3984.013!2d101.5898!3d3.0748!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x31cc4bb34fe8d5c3%3A0x1!2s28%2C%20Jalan%20SS%2015%2F4%2C%20SS%2015%2C%2047500%20Subang%20Jaya%2C%20Selangor!5e0!3m2!1sen!2smy!4v1"
        allowfullscreen loading="lazy" referrerpolicy="no-referrer-when-downgrade">
      </iframe>
    </div>
    <div class="contact-info">
      <p class="section-label" style="margin-bottom:8px;">Get In Touch</p>
      <div class="gold-line" style="margin-bottom:36px;"></div>


      <?php if ($interest !== ''): ?>
      <div class="contact-detail" id="promotion-interest">
        <p class="contact-detail-label">Ask about this promotion</p>
        <label for="interest-message" style="color:var(--gold);">Your message (you can edit it)</label>
        <textarea id="interest-message" rows="4" style="display:block;width:100%;margin:10px 0;padding:10px;"><?php echo htmlspecialchars("Hi SS15 Hair Salon, I'm interested in the " . $interest . " promotion. Could you tell me more?", ENT_QUOTES); ?></textarea>
        <a class="btn btn-solid" id="interest-whatsapp" href="https://wa.me/60189692726?text=<?php echo rawurlencode("Hi SS15 Hair Salon, I'm interested in the " . $interest . " promotion. Could you tell me more?"); ?>" target="_blank" rel="noopener">Send via WhatsApp</a>
      </div>
      <script>document.getElementById('interest-whatsapp').addEventListener('click', function() { this.href = 'https://wa.me/60189692726?text=' + encodeURIComponent(document.getElementById('interest-message').value); });</script>
      <?php endif; ?>
      <div class="contact-detail">
        <p class="contact-detail-label">Address</p>
        <p class="contact-detail-value">28, Jalan SS 15/4<br>First Floor, SS15<br>47500 Subang Jaya, Selangor</p>
      </div>

      <div class="contact-detail">
        <p class="contact-detail-label">Opening Hours</p>
        <p class="contact-detail-value">
          Monday – Sunday<br>
          <span style="color:var(--gold);">11:00 AM – 8:00 PM</span><br>
          <span style="font-size:.72rem;color:rgba(212,207,199,.55);">Open on public holidays</span>
        </p>
      </div>

      <div class="contact-detail">
        <p class="contact-detail-label">WhatsApp</p>
        <p class="contact-detail-value">
          <a href="https://wa.me/60189692726" target="_blank" style="color:var(--gold);text-decoration:none;">018-969 2726</a>
        </p>
      </div>

      <div class="social-row">
        <a class="social-btn" href="https://wa.me/60189692726" target="_blank">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
          WhatsApp
        </a>
         
        <a class="social-btn" href="https://www.instagram.com/ss15hairsalon/" target="_blank">
          <svg width="14" height="14" viewBox="4 0 5 20" fill="currentColor"><path d="M8 0C5.829 0 5.556.01 4.703.048 3.85.088 3.269.222 2.76.42a3.9 3.9 0 0 0-1.417.923A3.9 3.9 0 0 0 .42 2.76C.222 3.268.087 3.85.048 4.7.01 5.555 0 5.827 0 8.001c0 2.172.01 2.444.048 3.297.04.852.174 1.433.372 1.942.205.526.478.972.923 1.417.444.445.89.719 1.416.923.51.198 1.09.333 1.942.372C5.555 15.99 5.827 16 8 16s2.444-.01 3.298-.048c.851-.04 1.434-.174 1.943-.372a3.9 3.9 0 0 0 1.416-.923c.445-.445.718-.891.923-1.417.197-.509.332-1.09.372-1.942C15.99 10.445 16 10.173 16 8s-.01-2.445-.048-3.299c-.04-.851-.175-1.433-.372-1.941a3.9 3.9 0 0 0-.923-1.417A3.9 3.9 0 0 0 13.24.42c-.51-.198-1.092-.333-1.943-.372C10.443.01 10.172 0 7.998 0zm-.717 1.442h.718c2.136 0 2.389.007 3.232.046.78.035 1.204.166 1.486.275.373.145.64.319.92.599s.453.546.598.92c.11.281.24.705.275 1.485.039.843.047 1.096.047 3.231s-.008 2.389-.047 3.232c-.035.78-.166 1.203-.275 1.485a2.5 2.5 0 0 1-.599.919c-.28.28-.546.453-.92.598-.28.11-.704.24-1.485.276-.843.038-1.096.047-3.232.047s-2.39-.009-3.233-.047c-.78-.036-1.203-.166-1.485-.276a2.5 2.5 0 0 1-.92-.598 2.5 2.5 0 0 1-.6-.92c-.109-.281-.24-.705-.275-1.485-.038-.843-.046-1.096-.046-3.233s.008-2.388.046-3.231c.036-.78.166-1.204.276-1.486.145-.373.319-.64.599-.92s.546-.453.92-.598c.282-.11.705-.24 1.485-.276.738-.034 1.024-.044 2.515-.045zm4.988 1.328a.96.96 0 1 0 0 1.92.96.96 0 0 0 0-1.92m-4.27 1.122a4.109 4.109 0 1 0 0 8.217 4.109 4.109 0 0 0 0-8.217m0 1.441a2.667 2.667 0 1 1 0 5.334 2.667 2.667 0 0 1 0-5.334"/></svg>
          Instagram
        </a>
        
        <a class="social-btn" href="https://www.facebook.com/people/SS-15-HAIR-SALON/61575417067473/?rdid=gD4MdCwpmX8LKHr0&share_url=https%3A%2F%2Fwww.facebook.com%2Fshare%2F18rUmsVzfs%2F" target="_blank">
          <svg width="14" height="14" viewBox="3 0 5 20" fill="currentColor"><path d="M16 8.049c0-4.446-3.582-8.05-8-8.05C3.58 0-.002 3.603-.002 8.05c0 4.017 2.926 7.347 6.75 7.951v-5.625h-2.03V8.05H6.75V6.275c0-2.017 1.195-3.131 3.022-3.131.876 0 1.791.157 1.791.157v1.98h-1.009c-.993 0-1.303.621-1.303 1.258v1.51h2.218l-.354 2.326H9.25V16c3.824-.604 6.75-3.934 6.75-7.951"/></svg>
          facebook
        </a>
      </div>
    </div>
  </section>

  <footer>
    <div class="footer-logo">SS15 <span>Hair Salon</span></div>
    <div class="footer-copy">© 2025 SS15 Hair Salon · All rights reserved</div>
  </footer>
</div>

<?php include 'includes/footer.php'; ?>
