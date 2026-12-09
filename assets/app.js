(function () {
  const form = document.getElementById('profileForm');
  const themeToggle = document.getElementById('themeToggle');
  const themeInput = document.getElementById('themeInput');

  if (themeToggle && themeInput) {
    themeToggle.addEventListener('change', function () {
      themeInput.value = this.checked ? 'light' : 'dark';
      const preview = document.querySelector('.preview-wrap');
      if (preview) {
        preview.classList.toggle('light', this.checked);
        preview.classList.toggle('dark', !this.checked);
      }
    });
  }

  function bindLivePreview() {
    if (!form) return;
    form.querySelectorAll('input, textarea').forEach(function (field) {
      field.addEventListener('input', function () {
        const name = this.name;
        const card = document.querySelector('.profile-card');
        if (!card) return;
        if (name === 'display_name') card.querySelector('h2').textContent = this.value || 'Pangalan Mo';
        if (name === 'handle') card.querySelector('.handle').textContent = this.value || '@username';
        if (name === 'bio') card.querySelector('.bio').textContent = this.value || 'Content Creator • Digital Builder';
        if (name === 'map_label') {
          const mapText = card.querySelector('.map-card strong');
          if (mapText) mapText.textContent = this.value || 'Open in Google Maps';
        }
        if (name === 'spotify_embed_url') {
          const spotify = card.querySelector('.spotify');
          if (spotify) spotify.src = this.value;
        }
      });
    });
  }

  bindLivePreview();

  const qrContainer = document.getElementById('qrcode');
  if (qrContainer && window.PUBLIC_PROFILE_URL && window.QRCode) {
    new QRCode(qrContainer, {
      text: window.PUBLIC_PROFILE_URL,
      width: 120,
      height: 120,
      colorDark: '#0f172a',
      colorLight: '#ffffff',
      correctLevel: QRCode.CorrectLevel.H
    });
  }

  const downloadQr = document.getElementById('downloadQr');
  if (downloadQr) {
    downloadQr.addEventListener('click', function () {
      const canvas = qrContainer && qrContainer.querySelector('canvas');
      const image = qrContainer && qrContainer.querySelector('img');
      const source = canvas || image;
      if (!source) return;
      const link = document.createElement('a');
      link.download = 'digital-profile-qr.png';
      link.href = source.toDataURL ? source.toDataURL('image/png') : source.src;
      link.click();
    });
  }

  const lightbox = document.getElementById('lightbox');
  document.querySelectorAll('[data-lightbox]').forEach(function (photo) {
    photo.addEventListener('click', function () {
      if (!lightbox) return;
      lightbox.querySelector('img').src = this.src;
      lightbox.classList.add('open');
      lightbox.setAttribute('aria-hidden', 'false');
    });
  });
  if (lightbox) {
    lightbox.addEventListener('click', function () {
      this.classList.remove('open');
      this.setAttribute('aria-hidden', 'true');
    });
  }
})();
