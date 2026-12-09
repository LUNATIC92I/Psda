// Documents: QR codes and print (the browser's "Save as PDF" produces the PDF file).
(() => {
  if (window.QRCode) {
    document.querySelectorAll('[data-qr]').forEach(el => new QRCode(el, { text: el.dataset.qr, width: +(el.dataset.size || 96), height: +(el.dataset.size || 96), colorDark: '#14263D', colorLight: '#ffffff', correctLevel: QRCode.CorrectLevel.M }));
  }
  document.querySelectorAll('[data-print]').forEach(b => b.addEventListener('click', () => window.print()));
  if (new URLSearchParams(location.search).get('print') === '1') window.addEventListener('load', () => setTimeout(() => window.print(), 400));
})();
