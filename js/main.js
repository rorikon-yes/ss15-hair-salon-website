// =============================================
//  SS15 Hair Salon — Main JavaScript
//  Rapid Application Development Project
// =============================================

// ── FORM VALIDATION ──
  function todayStr() {
    // Use local date instead of toISOString() because toISOString() uses UTC.
    // Malaysia is UTC+8, so early morning local time can still be yesterday in UTC.
    const d = new Date();
    const year = d.getFullYear();
    const month = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
  }

  function setField(id, valid, forceShow) {
    const wrap = document.getElementById('ff-' + id);
    if (!wrap) return;
    const err = document.getElementById('err-' + id);
    if (valid) {
      wrap.classList.remove('has-error');
      wrap.classList.add('is-valid');
      if (err) err.style.display = 'none';
    } else if (forceShow) {
      wrap.classList.add('has-error');
      wrap.classList.remove('is-valid');
      if (err) err.style.display = 'block';
    } else {
      wrap.classList.remove('has-error', 'is-valid');
      if (err) err.style.display = 'none';
    }
    return valid;
  }

  function validateName(force) {
    const v = document.getElementById('f-name').value.trim();
    // Alphabets and spaces only, no numbers or symbols.
    const ok = /^[A-Za-z ]{2,100}$/.test(v);
    return setField('name', ok, force || v.length > 0);
  }
  function validateEmail(force) {
    const v = document.getElementById('f-email').value.trim();
    const ok = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v);
    return setField('email', ok, force || v.length > 0);
  }
  function validateContact(force) {
    const v = document.getElementById('f-contact').value.trim().replace(/[\s\-]/g, '');
    // Accept: 01XXXXXXXX, +601XXXXXXXX, 601XXXXXXXX (8-11 digits after prefix)
    const ok = /^(\+?60|0)1[0-9]{7,9}$/.test(v);
    return setField('contact', ok, force || v.length > 0);
  }
  function updateServicePointsPreview() {
    const sel = document.getElementById('f-service');
    const preview = document.getElementById('service-points-preview');
    if (!sel || !preview) return;

    const selected = sel.options[sel.selectedIndex];
    if (!sel.value || !selected) {
      preview.textContent = 'Earn 1 point per RM10 of the minimum service price. Points are added after completion.';
      return;
    }

    const points = parseInt(selected.dataset.points || '0', 10);
    const minPrice = selected.dataset.minPrice || '';
    preview.textContent = `Earn ${points} point${points === 1 ? '' : 's'} after completion (based on RM${minPrice} minimum price).`;
  }

  function validateService(force) {
    const sel = document.getElementById('f-service');
    const ok = sel.value !== '';
    updateServicePointsPreview();
    return setField('service', ok, force || sel.value.length > 0);
  }

  function validateDate(force) {
    const v = document.getElementById('f-date').value;
    const ok = v >= todayStr();
    const valid = setField('date', ok, force || v.length > 0);
    // Re-validate time when date changes (past-time check depends on date)
    if (v) validateTime(false);
    return valid;
  }
  function validateTime(force) {
    const timeVal = document.getElementById('f-time').value; // HH:MM
    const dateVal = document.getElementById('f-date').value;
    if (!timeVal) return setField('time', false, force);
    const [h, m] = timeVal.split(':').map(Number);
    // Must be within 11:00–20:00
    const inHours = (h > 11 || (h === 11 && m >= 0)) && (h < 20 || (h === 20 && m === 0));
    let notPast = true;
    if (dateVal === todayStr()) {
      const now = new Date();
      const chosen = new Date(); chosen.setHours(h, m, 0, 0);
      notPast = chosen > now;
    }
    return setField('time', inHours && notPast, force || timeVal.length > 0);
  }

  function liveValidate(field) {
    if (field === 'name')    validateName(false);
    if (field === 'email')   validateEmail(false);
    if (field === 'contact') validateContact(false);
    if (field === 'date')    { validateDate(false); loadAvailableTimeSlots(); }
    if (field === 'service') { validateService(false); loadAvailableTimeSlots(); }
    if (field === 'time')    validateTime(false);
  }

  // Set today as minimum date on load
  window.addEventListener('DOMContentLoaded', () => {
    const dateInput = document.getElementById('f-date');
    const serviceSelect = document.getElementById('f-service');
    updateServicePointsPreview();
    if (dateInput) {
      dateInput.min = todayStr();
      if (dateInput.value && dateInput.value < todayStr()) {
        dateInput.value = todayStr();
      }
    }
    // Only load slots when both date and service are set
    if (dateInput && dateInput.value && serviceSelect && serviceSelect.value) {
      loadAvailableTimeSlots();
    }
  });


  // Returns the correct PHP endpoint for browser, Android emulator WebView, or file:// testing.
  function getAppointmentEndpoint() {
    // If the website is loaded from XAMPP, this becomes:
    // http://10.0.2.2/ss15_rad_project/submit_appointment.php or
    // http://localhost/ss15_rad_project/submit_appointment.php
    if (window.location.protocol === 'http:' || window.location.protocol === 'https:') {
      return new URL('submit_appointment.php', window.location.href).href;
    }

    // If Flutter is loading local HTML files with file://, use Android emulator's address for host PC.
    // For a real phone, change 10.0.2.2 to your computer IP, e.g. http://192.168.1.20/ss15_rad_project/submit_appointment.php
    return 'http://10.0.2.2/ss15_rad_project/submit_appointment.php';
  }



  async function loadAvailableTimeSlots() {
    const dateInput = document.getElementById('f-date');
    const timeInput = document.getElementById('f-time');
    const serviceSelect = document.getElementById('f-service');
    if (!dateInput || !timeInput) return;

    const selectedDate = dateInput.value;
    const selectedService = serviceSelect ? serviceSelect.value : '';

    // Show loading spinner inside the time select
    timeInput.innerHTML = '<option value="" disabled>Loading slots...</option>';

    if (!selectedDate || selectedDate < todayStr()) {
      timeInput.innerHTML = '<option value="">Select a valid date first</option>';
      validateTime(false);
      return;
    }
    if (!selectedService) {
      timeInput.innerHTML = '<option value="">Select a service first</option>';
      validateTime(false);
      return;
    }

    // Read service duration (minutes) from the selected option's data attribute
    const selectedOpt = serviceSelect.options[serviceSelect.selectedIndex];
    const duration = selectedOpt && selectedOpt.dataset.duration ? parseInt(selectedOpt.dataset.duration, 10) : 30;

    try {
      const endpoint = new URL('get_available_slots.php', window.location.href);
      endpoint.searchParams.set('date', selectedDate);
      endpoint.searchParams.set('duration', duration);
      const response = await fetch(endpoint.href, { headers: { 'Accept': 'application/json' } });
      const result = await response.json();

      if (!response.ok || !result.success) throw new Error(result.message || 'Unable to load slots.');

      if (!result.slots.length) {
        timeInput.innerHTML = '<option value="">No slots available</option>';
        validateTime(false);
        return;
      }

      timeInput.innerHTML = '<option value="">Select available time</option>';
      result.slots.forEach(slot => {
        const opt = document.createElement('option');
        opt.value = slot;
        opt.textContent = slot;
        timeInput.appendChild(opt);
      });
      validateTime(false);
    } catch (err) {
      timeInput.innerHTML = '<option value="">Unable to load slots</option>';
      console.error(err);
      validateTime(false);
    }
  }

  async function submitForm() {
    // Force-validate all fields
    const ok = [
      validateName(true),
      validateEmail(true),
      validateContact(true),
      validateDate(true),
      validateService(true),
      validateTime(true)
    ].every(Boolean);

    if (!ok) {
      // Scroll to first error
      const firstErr = document.querySelector('.has-error input, .has-error textarea');
      if (firstErr) firstErr.scrollIntoView({ behavior: 'smooth', block: 'center' });
      return;
    }

    const name    = document.getElementById('f-name').value.trim();
    const email   = document.getElementById('f-email').value.trim();
    const contact = document.getElementById('f-contact').value.trim();
    const date    = document.getElementById('f-date').value;
    const service = document.getElementById('f-service').value;
    const time    = document.getElementById('f-time').value;
    const msg     = document.getElementById('f-msg').value.trim();

    const submitBtn = document.querySelector('.form-submit');
    submitBtn.disabled = true;
    submitBtn.textContent = 'Saving...';

    try {
      const response = await fetch(getAppointmentEndpoint(), {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        body: JSON.stringify({
          name: name,
          email: email,
          contact: contact,
          date: date,
          service: service,
          time: time,
          message: msg,
          csrf_token: document.getElementById('booking-csrf').value
        })
      });

      const responseText = await response.text();
      let result;
      try {
        result = JSON.parse(responseText);
      } catch (parseError) {
        throw new Error('Server did not return JSON. Response: ' + responseText.substring(0, 180));
      }

      if (!response.ok || !result.success) {
        throw new Error(result.message || 'Failed to save appointment.');
      }

      document.getElementById('formSuccess').style.display = 'block';
      document.getElementById('formSuccess').innerHTML =
        '<p>✦ &nbsp;' + result.message + ' &nbsp;✦</p>';
      submitBtn.style.display = 'none';

      // Optional: still open WhatsApp after saving to database.
      const wa = encodeURIComponent(
        `Hi SS15 Hair Salon! I'd like to book an appointment.
Name: ${name}
Email: ${email}
Contact: ${contact}
Date: ${date}
Time: ${time}` +
        (msg ? `
Note: ${msg}` : '')
      );
      setTimeout(() => {
        window.open(`https://wa.me/60189692726?text=${wa}`, '_blank');
      }, 800);

    } catch (err) {
      alert('Error: ' + err.message);
      submitBtn.disabled = false;
      submitBtn.textContent = 'Submit';
    }
  }

  // Page routing
  function showPage(id) {
    closeLightbox(); // make sure the gallery preview never stays open on other pages
    document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
    document.getElementById('page-' + id).classList.add('active');
    document.querySelectorAll('.nav-links a').forEach(a => a.classList.remove('active'));
    const navEl = document.getElementById('nav-' + id);
    if (navEl) navEl.classList.add('active');
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  // Mobile menu
  function toggleMenu() {
    document.getElementById('mobileMenu').classList.toggle('open');
  }

  // Navbar scroll effect
  window.addEventListener('scroll', () => {
    document.getElementById('navbar').classList.toggle('scrolled', window.scrollY > 60);
  });

// ── LIGHTBOX — gallery page only ──
  let galleryImages = [];
  let currentIndex  = 0;

  function buildGalleryImages() {
    // Only collect images from the gallery page.
    const items = Array.from(document.querySelectorAll('#page-gallery .gallery-item img'));
    galleryImages = items.map(img => img.src);
  }

  function openLightbox(index) {
    buildGalleryImages();
    if (!galleryImages.length) return;

    currentIndex = index;
    updateLightboxImage();

    const lightbox = document.getElementById('lightbox');
    if (!lightbox) return;
    lightbox.hidden = false;
    lightbox.classList.add('active');
    document.body.style.overflow = 'hidden';
  }

  function updateLightboxImage() {
    const img = document.getElementById('lightbox-img');
    if (!img || !galleryImages.length) return;

    img.style.animation = 'none';
    void img.offsetHeight; // restart animation
    img.style.animation = '';
    img.src = galleryImages[currentIndex];

    const counter = document.getElementById('lightbox-counter');
    if (counter) counter.textContent = (currentIndex + 1) + ' / ' + galleryImages.length;
  }

  function closeLightbox() {
    const lightbox = document.getElementById('lightbox');
    if (!lightbox) return;
    lightbox.classList.remove('active');
    lightbox.hidden = true;
    document.body.style.overflow = '';
  }

  function closeLightboxOnBg(e) {
    if (e.target === document.getElementById('lightbox')) closeLightbox();
  }

  function shiftImage(dir) {
    if (!galleryImages.length) buildGalleryImages();
    if (!galleryImages.length) return;

    currentIndex = (currentIndex + dir + galleryImages.length) % galleryImages.length;
    updateLightboxImage();
  }

  document.addEventListener('keydown', e => {
    const lightbox = document.getElementById('lightbox');
    if (!lightbox || !lightbox.classList.contains('active')) return;

    if (e.key === 'Escape')     closeLightbox();
    if (e.key === 'ArrowLeft')  shiftImage(-1);
    if (e.key === 'ArrowRight') shiftImage(1);
  });
