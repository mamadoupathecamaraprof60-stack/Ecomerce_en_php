(() => {
  const container = document.querySelector('[data-shop-qr]');
  if (!container) return;

  const status = container.querySelector('[data-qr-status]');
  const downloadButton = document.querySelector('[data-qr-download]');
  try {
    if (typeof window.QRCode !== 'function') {
      throw new Error('La bibliothèque QRCode.js est indisponible.');
    }
    if (!downloadButton) {
      throw new Error('Le bouton de téléchargement du QR code est introuvable.');
    }

    const shopUrl = new URL(container.dataset.shopPath, window.location.origin).href;
    const shopLink = document.querySelector('[data-shop-link]');
    if (shopLink) {
      shopLink.href = shopUrl;
      shopLink.textContent = shopUrl;
    }
    new window.QRCode(container, {
      text: shopUrl,
      width: 220,
      height: 220,
      colorDark: '#18332c',
      colorLight: '#ffffff',
      correctLevel: window.QRCode.CorrectLevel.H,
    });

    const canvas = container.querySelector('canvas');
    if (!canvas) {
      throw new Error('Le navigateur ne peut pas afficher le QR code.');
    }

    canvas.setAttribute('role', 'img');
    canvas.setAttribute('aria-label', `QR code pour ${shopUrl}`);
    if (status) status.remove();
    downloadButton.disabled = false;
    downloadButton.addEventListener('click', () => {
      const link = document.createElement('a');
      link.href = canvas.toDataURL('image/png');
      link.download = downloadButton.dataset.qrFilename;
      link.click();
    });
  } catch (error) {
    if (status) {
      status.textContent = 'QR code indisponible. Vérifiez votre connexion puis rechargez la page.';
    }
    console.error(error);
  }
})();
