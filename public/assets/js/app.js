'use strict';
// Améliorations facultatives : tous les formulaires fonctionnent aussi sans JavaScript.
(function () {
  const MAX_SIDE = 1200;

  // Photo : aperçu, et réduction sur le téléphone avant l'envoi (moins de données, envoi plus rapide).
  const input = document.getElementById('photo');
  const zone = document.querySelector('[data-photo]');
  let shrinking = Promise.resolve();

  async function shrink() {
    const file = input.files[0];
    if (!file || !window.createImageBitmap) return;
    let bitmap;
    try {
      bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
    } catch (e) {
      return; // format inconnu du navigateur : le serveur donnera le message d'erreur
    }
    const scale = Math.min(1, MAX_SIDE / Math.max(bitmap.width, bitmap.height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(bitmap.width * scale);
    canvas.height = Math.round(bitmap.height * scale);
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = '#fff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    ctx.drawImage(bitmap, 0, 0, canvas.width, canvas.height);

    let img = zone.querySelector('img');
    if (!img) {
      img = document.createElement('img');
      zone.prepend(img);
    }
    img.alt = 'Photo choisie';
    img.src = canvas.toDataURL('image/jpeg', 0.7);
    zone.querySelector('strong').textContent = 'Changer la photo';

    const blob = await new Promise((done) => canvas.toBlob(done, 'image/jpeg', 0.85));
    if (blob && blob.size < file.size && input.files[0] === file) {
      const list = new DataTransfer();
      list.items.add(new File([blob], 'photo.jpg', { type: 'image/jpeg' }));
      input.files = list.files;
    }
  }
  if (input && zone) {
    input.addEventListener('change', () => { shrinking = shrink().catch(() => {}); });
  }

  // Un seul envoi, même si l'on appuie deux fois ; on attend la fin de la réduction de la photo.
  document.querySelectorAll('form[data-once]').forEach((form) => {
    let sent = false;
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (sent) return;
      sent = true;
      const button = form.querySelector('[type=submit]');
      button.disabled = true;
      button.textContent = 'Envoi en cours…';
      await shrinking;
      form.submit();
    });
  });
  // Retour arrière : la page peut revenir de la mémoire du navigateur avec le bouton bloqué.
  window.addEventListener('pageshow', (event) => {
    if (event.persisted && document.querySelector('form[data-once]')) location.reload();
  });

  // Commande : le total suit la zone de livraison choisie.
  const checkout = document.querySelector('[data-checkout]');
  if (checkout) {
    const zone = checkout.querySelector('[name=zone_id]');
    const money = (n) => n.toLocaleString('fr-FR') + ' F';
    const show = () => {
      const fee = zone.selectedOptions[0].dataset.fee;
      checkout.querySelector('[data-fee-out]').textContent = fee === undefined ? 'à choisir' : money(Number(fee));
      checkout.querySelector('[data-total-out]').textContent = money(Number(checkout.dataset.checkout) + Number(fee || 0));
    };
    zone.addEventListener('change', show);
    show();
  }

  // Région, zone de livraison : le choix s'applique tout de suite.
  document.querySelectorAll('form[data-auto] select').forEach((select) => {
    select.addEventListener('change', () => select.form.submit());
  });

  // Menu du compte : se ferme au clic ailleurs ou avec Échap.
  const menu = document.querySelector('.agro-menu');
  if (menu) {
    document.addEventListener('click', (event) => { if (!menu.contains(event.target)) menu.open = false; });
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape') menu.open = false; });
  }

  // Graphique : montant du jour au survol ou au toucher.
  document.querySelectorAll('[data-chart]').forEach((chart) => {
    const plot = chart.querySelector('.agro-chart-plot');
    const tip = chart.querySelector('.agro-tip');
    chart.querySelectorAll('g').forEach((bar) => {
      bar.addEventListener('pointerenter', () => {
        tip.textContent = bar.dataset.day + ' : ' + bar.dataset.label;
        tip.hidden = false;
        const box = bar.getBoundingClientRect();
        const area = plot.getBoundingClientRect();
        const half = tip.offsetWidth / 2;
        const x = box.left + box.width / 2 - area.left;
        tip.style.left = Math.max(half, Math.min(area.width - half, x)) + 'px';
      });
    });
    plot.addEventListener('pointerleave', () => { tip.hidden = true; });
  });

  // Prix : unité choisie et montant reçu après commission.
  const price = document.getElementById('prix_unitaire');
  const net = document.querySelector('[data-net]');
  const unitLabel = document.querySelector('[data-unit-label]');
  if (price && unitLabel) {
    const initial = net && net.textContent;
    const refresh = () => {
      const unit = document.querySelector('[name=unite]:checked').value;
      unitLabel.textContent = 'par ' + unit;
      if (!net) return;
      const value = parseInt(price.value, 10);
      const rate = parseFloat(net.dataset.rate);
      net.textContent = value > 0
        ? 'Vous recevrez environ ' + Math.round(value * (1 - rate / 100)).toLocaleString('fr-FR') + ' F par ' + unit
          + ' (commission de ' + String(rate).replace('.', ',') + ' %).'
        : initial;
    };
    price.addEventListener('input', refresh);
    document.querySelectorAll('[name=unite]').forEach((radio) => radio.addEventListener('change', refresh));
    refresh();
  }
})();
