document.querySelectorAll('form[data-confirm]').forEach((form) => {
  form.addEventListener('submit', (event) => {
    if (!window.confirm(form.dataset.confirm)) event.preventDefault();
  });
});

document.querySelectorAll('[data-share-button]').forEach((button) => {
  button.addEventListener('click', async () => {
    const url = new URL(button.dataset.shareUrl, window.location.origin).href;
    const title = button.dataset.shareTitle || document.title;
    const text = `Découvrez ${title} sur Ecowatshap`;
    const status = document.querySelector('[data-share-status]');
    try {
      if (navigator.share) {
        await navigator.share({ title, text, url });
        if (status) status.textContent = 'Lien partagé.';
      } else {
        window.location.assign(`https://wa.me/?text=${encodeURIComponent(`${text} ${url}`)}`);
      }
    } catch (error) {
      if (error.name !== 'AbortError') {
        window.location.assign(`https://wa.me/?text=${encodeURIComponent(`${text} ${url}`)}`);
      }
    }
  });
});

document.querySelectorAll('[data-copy-url]').forEach((button) => {
  button.addEventListener('click', async () => {
    const url = new URL(button.dataset.copyUrl, window.location.origin).href;
    const status = document.querySelector('[data-share-status]');
    try {
      if (navigator.clipboard && window.isSecureContext) {
        await navigator.clipboard.writeText(url);
      } else {
        const field = document.createElement('textarea');
        field.value = url;
        field.setAttribute('readonly', '');
        field.style.position = 'absolute';
        field.style.left = '-9999px';
        document.body.append(field);
        field.select();
        const copied = document.execCommand('copy');
        field.remove();
        if (!copied) throw new Error('Copie indisponible');
      }
      if (status) status.textContent = 'Lien copié dans le presse-papiers.';
    } catch (error) {
      if (status) status.textContent = 'Impossible de copier le lien depuis ce navigateur.';
      console.error(error);
    }
  });
});

(() => {
  const data = document.querySelector('#store-data');
  if (!data) return;

  const store = JSON.parse(data.textContent);
  const productList = Array.isArray(store.products) ? store.products : Object.values(store.products || {});
  const products = new Map(productList.map((product) => [Number(product.id), product]));
  const storageKey = `ecowatshap-cart:${store.slug}`;
  let cart = {};

  try {
    const saved = JSON.parse(localStorage.getItem(storageKey) || '{}');
    if (saved && typeof saved === 'object' && !Array.isArray(saved)) {
      for (const [id, quantity] of Object.entries(saved)) {
        const numericId = Number(id);
        const numericQuantity = Number(quantity);
        if (products.has(numericId) && Number.isInteger(numericQuantity) && numericQuantity > 0 && numericQuantity < 100) {
          cart[numericId] = numericQuantity;
        }
      }
    }
  } catch {
    cart = {};
  }

  const count = document.querySelector('[data-cart-count]');
  const itemList = document.querySelector('[data-cart-items]');
  const totalLabel = document.querySelector('[data-cart-total]');
  const checkout = document.querySelector('[data-checkout]');
  const money = (amount) => `${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(amount)} ${store.currency}`;

  function render() {
    const entries = Object.entries(cart).filter(([id, quantity]) => products.has(Number(id)) && quantity > 0);
    const itemCount = entries.reduce((sum, [, quantity]) => sum + quantity, 0);
    const total = entries.reduce((sum, [id, quantity]) => sum + products.get(Number(id)).price * quantity, 0);
    count.textContent = String(itemCount);
    totalLabel.textContent = money(total);
    checkout.disabled = entries.length === 0;

    if (!entries.length) {
      itemList.replaceChildren();
      const empty = document.createElement('p');
      empty.className = 'text-secondary text-center py-5';
      empty.textContent = 'Votre panier est vide.';
      itemList.append(empty);
    } else {
      itemList.replaceChildren();
      for (const [id, quantity] of entries) {
        const product = products.get(Number(id));
        const row = document.createElement('div');
        row.className = 'cart-item d-flex justify-content-between gap-2 align-items-start border-bottom py-3';
        const details = document.createElement('div');
        const name = document.createElement('div');
        name.className = 'fw-semibold';
        name.textContent = product.name;
        const price = document.createElement('div');
        price.className = 'small text-secondary';
        price.textContent = `${quantity} × ${money(product.price)}`;
        details.append(name, price);
        const controls = document.createElement('div');
        controls.className = 'd-flex align-items-center gap-1';
        const minus = document.createElement('button');
        minus.className = 'btn btn-sm btn-outline-secondary';
        minus.type = 'button';
        minus.textContent = '−';
        minus.setAttribute('aria-label', `Retirer un ${product.name}`);
        minus.addEventListener('click', () => update(product.id, -1));
        const quantityLabel = document.createElement('span');
        quantityLabel.className = 'small px-1';
        quantityLabel.textContent = String(quantity);
        const plus = document.createElement('button');
        plus.className = 'btn btn-sm btn-outline-secondary';
        plus.type = 'button';
        plus.textContent = '+';
        plus.setAttribute('aria-label', `Ajouter un ${product.name}`);
        plus.addEventListener('click', () => update(product.id, 1));
        controls.append(minus, quantityLabel, plus);
        row.append(details, controls);
        itemList.append(row);
      }
    }
    try {
      localStorage.setItem(storageKey, JSON.stringify(cart));
    } catch {
      // Le panier reste utilisable même si le navigateur bloque le stockage local.
    }
  }

  function update(id, change) {
    const next = (cart[id] || 0) + change;
    if (next <= 0) delete cart[id];
    else if (next <= 99) cart[id] = next;
    render();
  }

  document.querySelectorAll('[data-add-product]').forEach((button) => {
    button.addEventListener('click', () => {
      update(Number(button.dataset.addProduct), 1);
      button.innerHTML = '<i class="bi bi-check2 me-1"></i>Ajouté';
      window.setTimeout(() => { button.innerHTML = '<i class="bi bi-plus-lg me-1"></i>Ajouter au panier'; }, 1000);
    });
  });

  checkout?.addEventListener('click', () => {
    const entries = Object.entries(cart).filter(([id, quantity]) => products.has(Number(id)) && quantity > 0);
    if (!entries.length || !/^\d{8,15}$/.test(store.phone)) return;
    const lines = entries.map(([id, quantity]) => {
      const product = products.get(Number(id));
      return `- ${product.name} × ${quantity} : ${money(product.price * quantity)}`;
    });
    const total = entries.reduce((sum, [id, quantity]) => sum + products.get(Number(id)).price * quantity, 0);
    const message = `Bonjour, je souhaite commander :\n${lines.join('\n')}\n\nTotal estimé : ${money(total)}\n\nMerci de me confirmer la disponibilité et la livraison.`;
    window.location.href = `https://wa.me/${store.phone}?text=${encodeURIComponent(message)}`;
  });

  render();
})();
