/* =================================================================
   AuraGlow — shared layout, cart & wishlist (used on every page)
   ================================================================= */

/* ---------- helpers ---------- */
const $ = (s, el = document) => el.querySelector(s);
const $$ = (s, el = document) => [...el.querySelectorAll(s)];
const fmt = (n) => `${STORE.currency} ${Math.round(n).toLocaleString("en-US")}`;
const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
const getProduct = (id) => PRODUCTS.find((p) => p.id === id);
const fullName = (p) => `${p.brand} ${p.name}`;
const waLink = (text) => `https://wa.me/${STORE.whatsapp}?text=${encodeURIComponent(text)}`;
const store = {
  get: (k, d) => { try { return JSON.parse(localStorage.getItem(k)) ?? d; } catch { return d; } },
  set: (k, v) => localStorage.setItem(k, JSON.stringify(v)),
};
const icon = (name, cls = "") => `<svg class="${cls}" aria-hidden="true"><use href="#i-${name}"/></svg>`;

/* ---------- server API (Laravel backend) ---------- */
// Relative URL so the site also works when installed in a sub-folder.
async function api(path, { method = "GET", data } = {}) {
  const res = await fetch("api/" + path, {
    method,
    headers: { "Accept": "application/json", ...(data ? { "Content-Type": "application/json" } : {}) },
    body: data ? JSON.stringify(data) : undefined,
  });
  let body = {};
  try { body = await res.json(); } catch { /* empty or non-JSON body */ }
  if (!res.ok) {
    const first = body.errors ? Object.values(body.errors).flat()[0] : null;
    const err = new Error(first || body.message || (res.status === 429 ? "Too many attempts — please wait a minute and try again." : "Something went wrong. Please try again."));
    err.status = res.status; err.body = body;
    throw err;
  }
  return body;
}

/* ---------- cart ---------- */
const Cart = {
  items() { return store.get("ag-cart", {}); },
  save(c) { store.set("ag-cart", c); Cart.changed(); },
  add(id, qty = 1) {
    const p = getProduct(id); if (!p || p.stock <= 0) return false;
    const c = Cart.items(); c[id] = Math.min((c[id] || 0) + qty, p.stock); Cart.save(c); return true;
  },
  setQty(id, qty) {
    const c = Cart.items(); const p = getProduct(id);
    if (qty <= 0) delete c[id]; else c[id] = Math.min(qty, p ? p.stock : qty);
    Cart.save(c);
  },
  remove(id) { const c = Cart.items(); delete c[id]; Cart.save(c); },
  clear() { Cart.save({}); store.set("ag-promo", null); },
  lines() {
    return Object.entries(Cart.items()).map(([id, qty]) => ({ p: getProduct(id), qty })).filter((l) => l.p);
  },
  count() { return Cart.lines().reduce((a, l) => a + l.qty, 0); },
  totals() {
    const subtotal = Cart.lines().reduce((a, l) => a + l.p.price * l.qty, 0);
    const promo = store.get("ag-promo", null);
    const pct = promo && STORE.promoCodes[promo] ? STORE.promoCodes[promo] : 0;
    const discount = Math.round(subtotal * pct / 100);
    const shipping = subtotal === 0 || subtotal - discount >= STORE.freeShippingOver ? 0 : STORE.shippingFee;
    return { subtotal, discount, promo: pct ? promo : null, pct, shipping, total: subtotal - discount + shipping };
  },
  changed() { updateBadges(); renderDrawer(); document.dispatchEvent(new CustomEvent("cart:change")); },
};

/* ---------- wishlist ---------- */
const Wish = {
  ids() { return store.get("ag-wish", []); },
  has(id) { return Wish.ids().includes(id); },
  toggle(id) {
    const w = Wish.ids(); const i = w.indexOf(id);
    i >= 0 ? w.splice(i, 1) : w.push(id);
    store.set("ag-wish", w); updateBadges();
    $$(`[data-wish="${id}"]`).forEach((b) => { b.classList.toggle("on", i < 0); b.setAttribute("aria-pressed", String(i < 0)); });
    document.dispatchEvent(new CustomEvent("wish:change"));
    return i < 0;
  },
};

/* ---------- product card (used by home, shop, wishlist, related) ---------- */
function productCard(p) {
  const out = p.stock <= 0;
  const low = !out && p.stock <= 5;
  const wished = Wish.has(p.id);
  return `
  <article class="card">
    <div class="card-media">
      <a href="product.html?id=${p.id}" aria-label="${esc(fullName(p))}">
        <img src="${p.images[0]}" alt="${esc(fullName(p))}" loading="lazy" />
      </a>
      <span class="card-brand">${esc(p.brand)}</span>
      ${p.tag ? `<span class="card-tag">${esc(p.tag)}</span>` : ""}
      ${p.compareAt ? `<span class="card-tag sale">Sale</span>` : ""}
      <button class="wish-btn ${wished ? "on" : ""}" data-wish="${p.id}" aria-pressed="${wished}" aria-label="Save ${esc(fullName(p))} to wishlist">${icon("heart")}</button>
      ${low ? `<span class="card-stock">Only ${p.stock} left</span>` : ""}
    </div>
    <div class="card-body">
      <h3><a href="product.html?id=${p.id}">${esc(fullName(p))}</a></h3>
      <p class="card-sub">${esc(p.size)} · ${esc(p.skin[0])}</p>
      <p class="card-price">${fmt(p.price)} ${p.compareAt ? `<s>${fmt(p.compareAt)}</s>` : ""}</p>
      <button class="btn btn-green btn-sm" data-add="${p.id}" ${out ? "disabled" : ""}>
        ${icon("bag")} ${out ? "Out of Stock" : "Add to Bag"}
      </button>
    </div>
  </article>`;
}

/* ---------- SVG sprite ---------- */
const SPRITE = `
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>
  <symbol id="sprig" viewBox="0 0 48 20"><path d="M2 10 H46" stroke="currentColor" stroke-width="1.2" fill="none"/><path d="M14 10 C12 4 18 2 20 3 C20 7 17 10 14 10Z M14 10 C12 16 18 18 20 17 C20 13 17 10 14 10Z M26 10 C24 5 29 3 31 4 C31 8 28 10 26 10Z M26 10 C24 15 29 17 31 16 C31 12 28 10 26 10Z M37 10 C36 6 40 5 41 6 C41 9 39 10 37 10Z M37 10 C36 14 40 15 41 14 C41 11 39 10 37 10Z" fill="currentColor"/></symbol>
  <symbol id="logo-mark" viewBox="0 0 60 60"><defs><radialGradient id="lg-core" cx="40%" cy="35%" r="70%"><stop offset="0" stop-color="#f6dcc9"/><stop offset="1" stop-color="#c98a6c"/></radialGradient></defs><circle cx="30" cy="30" r="22" fill="none" stroke="#8a9a6a" stroke-width="10" stroke-dasharray="1.1 3.5"/><circle cx="30" cy="30" r="15" fill="none" stroke="#c98a6c" stroke-width="5" stroke-dasharray="1.4 2.6"/><circle cx="30" cy="30" r="9" fill="url(#lg-core)"/></symbol>
  <symbol id="i-bag" viewBox="0 0 24 24"><path d="M5 8h14l-1 13H6L5 8Z M9 8V6a3 3 0 0 1 6 0v2" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></symbol>
  <symbol id="i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="m16.5 16.5 4.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></symbol>
  <symbol id="i-arrow" viewBox="0 0 24 24"><path d="M4 12h15m-5-5 5 5-5 5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="i-chev" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="i-close" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></symbol>
  <symbol id="i-heart" viewBox="0 0 24 24"><path d="M12 20s-7.5-4.6-9.2-9.3C1.7 7.5 3.8 4.5 7 4.5c2 0 3.6 1.2 5 3 1.4-1.8 3-3 5-3 3.2 0 5.3 3 4.2 6.2C19.5 15.4 12 20 12 20Z" fill="var(--heart-fill, none)" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></symbol>
  <symbol id="i-globe" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M3 12h18M12 3c2.8 3 2.8 15 0 18M12 3c-2.8 3-2.8 15 0 18" fill="none" stroke="currentColor" stroke-width="1.6"/></symbol>
  <symbol id="i-insta" viewBox="0 0 24 24"><rect x="3.5" y="3.5" width="17" height="17" rx="5" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="17.2" cy="6.8" r="1.1" fill="currentColor"/></symbol>
  <symbol id="i-fb" viewBox="0 0 24 24"><path d="M14 8h3V4h-3c-2.8 0-4 1.8-4 4.3V10H7v4h3v7h4v-7h3l.6-4H14V8.6c0-.4.3-.6.7-.6Z" fill="currentColor"/></symbol>
  <symbol id="i-tiktok" viewBox="0 0 24 24"><path d="M15 3c.4 2.6 2 4.2 4.5 4.4v3.3c-1.6 0-3.1-.5-4.4-1.4v6.4A5.6 5.6 0 1 1 9.5 10v3.4a2.3 2.3 0 1 0 2.2 2.3V3H15Z" fill="currentColor"/></symbol>
  <symbol id="i-check" viewBox="0 0 24 24"><path d="m5 12.5 4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="i-shield" viewBox="0 0 24 24"><path d="M12 3 4.5 6v5.5c0 4.6 3.2 8.3 7.5 9.5 4.3-1.2 7.5-4.9 7.5-9.5V6L12 3Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="m8.5 12 2.5 2.5 4.5-5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="i-truck" viewBox="0 0 24 24"><path d="M2.5 6h11v10h-11zM13.5 9.5h4l3 3.5V16h-7" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><circle cx="6.5" cy="17.5" r="1.8" fill="#fff" stroke="currentColor" stroke-width="1.6"/><circle cx="17" cy="17.5" r="1.8" fill="#fff" stroke="currentColor" stroke-width="1.6"/></symbol>
  <symbol id="i-cash" viewBox="0 0 24 24"><rect x="2.5" y="6" width="19" height="12" rx="2" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="12" cy="12" r="2.8" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M6 9.5v5M18 9.5v5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></symbol>
  <symbol id="i-return" viewBox="0 0 24 24"><path d="M4 9h11a5 5 0 0 1 0 10H8" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><path d="m8 5-4 4 4 4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="i-chat" viewBox="0 0 24 24"><path d="M12 3.5a8.5 8.5 0 0 0-7.4 12.7L3.5 20.5l4.4-1.1A8.5 8.5 0 1 0 12 3.5Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M9 9.2c0 3 2.6 5.8 5.8 5.8l1-1.4-1.8-1-1 .8c-1-.4-2-1.4-2.4-2.4l.8-1-1-1.8L9 9.2Z" fill="currentColor"/></symbol>
  <symbol id="i-whatsapp" viewBox="0 0 24 24"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2c-1.6 0-3.1-.4-4.4-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1-.2-.1-1-.4-2-1.2-.7-.6-1.2-1.4-1.3-1.7-.1-.2 0-.4.1-.5l.4-.4.2-.4c.1-.1 0-.3 0-.4l-.8-1.9c-.2-.5-.4-.4-.6-.4h-.5c-.2 0-.4.1-.7.3-.2.3-.9.9-.9 2.2s.9 2.5 1 2.7c.1.2 1.8 2.8 4.4 3.9 2.2.9 2.6.7 3.1.7.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.3-.2-.5-.3Z" fill="currentColor"/></symbol>
  <symbol id="i-phone" viewBox="0 0 24 24"><path d="M5 3.5h3.5l1.5 4.5-2.2 1.4a11 11 0 0 0 6.8 6.8l1.4-2.2 4.5 1.5V19a1.5 1.5 0 0 1-1.6 1.5A16.5 16.5 0 0 1 3.5 5.1 1.5 1.5 0 0 1 5 3.5Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></symbol>
  <symbol id="i-mail" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="m3.5 6.5 8.5 6.5 8.5-6.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></symbol>
  <symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M12 7v5l3.5 2" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></symbol>
  <symbol id="i-pin" viewBox="0 0 24 24"><path d="M12 21s-6.5-6-6.5-11a6.5 6.5 0 0 1 13 0c0 5-6.5 11-6.5 11Z" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="12" cy="10" r="2.4" fill="none" stroke="currentColor" stroke-width="1.6"/></symbol>
  <symbol id="i-lock" viewBox="0 0 24 24"><rect x="5" y="10.5" width="14" height="10" rx="2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5" fill="none" stroke="currentColor" stroke-width="1.6"/></symbol>
  <symbol id="i-star" viewBox="0 0 24 24"><path d="m12 3.5 2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9l-5.2 2.7 1-5.8-4.3-4.1 5.9-.9L12 3.5Z" fill="currentColor"/></symbol>
  <symbol id="i-filter" viewBox="0 0 24 24"><path d="M4 6h16M7 12h10M10 18h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></symbol>
  <symbol id="i-minus" viewBox="0 0 24 24"><path d="M6 12h12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></symbol>
  <symbol id="i-plus" viewBox="0 0 24 24"><path d="M12 6v12M6 12h12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></symbol>
  <symbol id="i-trash" viewBox="0 0 24 24"><path d="M5 7h14M10 7V4.5h4V7M6.5 7l.8 12.5h9.4L17.5 7" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round"/></symbol>
  <symbol id="i-leaf" viewBox="0 0 24 24"><path d="M5 19C5 10 10 5 20 4c0 9-5 15-13 15H5Zm0 0 8-8" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="i-gift" viewBox="0 0 24 24"><rect x="3.5" y="8.5" width="17" height="4" rx="1" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M5 12.5v8h14v-8M12 8.5v12M12 8.5C10 8.5 7.5 8 7.5 6a2 2 0 0 1 4.5-.5L12 8.5Zm0 0c2 0 4.5-.5 4.5-2.5a2 2 0 0 0-4.5-.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></symbol>
  <symbol id="i-quote" viewBox="0 0 24 24"><path d="M5 18c2.5-1 4-3.5 4-6.5V6H4v6h3c0 2-1 3.6-2.6 4.4L5 18Zm10 0c2.5-1 4-3.5 4-6.5V6h-5v6h3c0 2-1 3.6-2.6 4.4L15 18Z" fill="currentColor"/></symbol>
</defs></svg>`;

/* ---------- header ---------- */
function headerHTML(active) {
  const brands = [...new Set(PRODUCTS.map((p) => p.brand))];
  const link = (key, href, label) => `<a href="${href}" class="nav-link ${active === key ? "active" : ""}">${label}</a>`;
  return `
  <a href="#main" class="skip-link">Skip to content</a>
  <div class="topbar" role="region" aria-label="Store announcements">
    <svg class="sprig flip"><use href="#sprig"/></svg>
    <div class="topbar-msgs">
      <span class="on">100% Authentic Products — Guaranteed</span>
      <span>Free island-wide delivery over ${fmt(STORE.freeShippingOver)}</span>
      <span>Cash on Delivery available across Sri Lanka</span>
    </div>
    <svg class="sprig"><use href="#sprig"/></svg>
  </div>
  <header class="header">
    <div class="container header-inner">
      <button class="menu-toggle" aria-label="Open menu" aria-expanded="false"><span></span><span></span><span></span></button>
      <a href="index.html" class="logo" aria-label="${STORE.name} — home">
        <svg class="logo-mark"><use href="#logo-mark"/></svg>
        <span class="logo-text"><span class="logo-name">AuraGlow</span><span class="logo-sub">Cosmetics</span><span class="logo-script">By Dasi</span></span>
      </a>
      <nav class="nav" aria-label="Main">
        ${link("home", "index.html", "Home")}
        ${link("shop", "shop.html", "Shop All")}
        <div class="nav-item">
          <a href="shop.html?cat=skincare" class="nav-link ${active === "skincare" ? "active" : ""}">Skincare ${icon("chev", "chev")}</a>
          <div class="dropdown">
            <a href="shop.html?cat=cleanser">Cleansers</a>
            <a href="shop.html?cat=serum">Serums &amp; Toners</a>
            <a href="shop.html?cat=moisturiser">Moisturisers &amp; Eye</a>
          </div>
        </div>
        <div class="nav-item">
          <a href="shop.html?cat=body" class="nav-link ${active === "body" ? "active" : ""}">Body &amp; Lip ${icon("chev", "chev")}</a>
          <div class="dropdown">
            <a href="shop.html?cat=body">Body Care</a>
            <a href="shop.html?cat=lip">Lip Care</a>
          </div>
        </div>
        <div class="nav-item">
          <a href="shop.html" class="nav-link">Brands ${icon("chev", "chev")}</a>
          <div class="dropdown">${brands.map((b) => `<a href="shop.html?brand=${encodeURIComponent(b)}">${esc(b)}</a>`).join("")}</div>
        </div>
        ${link("about", "about.html", "About")}
        ${link("contact", "contact.html", "Contact")}
      </nav>
      <div class="header-actions">
        <button class="icon-btn" aria-label="Search" data-search-toggle>${icon("search")}</button>
        <a href="wishlist.html" class="icon-btn" aria-label="Wishlist">${icon("heart")}<span class="badge" data-wish-count hidden>0</span></a>
        <button class="icon-btn" aria-label="Open shopping bag" data-cart-open>${icon("bag")}<span class="badge" data-cart-count>0</span></button>
      </div>
    </div>
    <div class="search-panel" id="searchPanel">
      <form class="container search-form" action="shop.html" role="search">
        ${icon("search")}
        <input type="search" name="q" placeholder="Search products, brands or ingredients…" aria-label="Search products" autocomplete="off" />
        <button class="btn btn-green btn-sm" type="submit">Search</button>
      </form>
      <div class="container search-suggest" id="searchSuggest"></div>
    </div>
  </header>`;
}

/* ---------- footer ---------- */
function footerHTML() {
  const home = document.body.dataset.nav === "home";
  return `
  ${home ? "" : `<section class="trust-strip">
    <div class="container trust-grid">
      <div class="trust-item">${icon("shield")}<div><strong>100% Authentic</strong><span>Genuine products only</span></div></div>
      <div class="trust-item">${icon("truck")}<div><strong>Island-wide Delivery</strong><span>${STORE.deliveryDays}</span></div></div>
      <div class="trust-item">${icon("cash")}<div><strong>Cash on Delivery</strong><span>Pay when you receive</span></div></div>
      <div class="trust-item">${icon("chat")}<div><strong>Skincare Advice</strong><span>Chat with us on WhatsApp</span></div></div>
    </div>
  </section>`}
  <section class="newsletter">
    <div class="container newsletter-inner">
      <div>
        <h2>Join the Glow List</h2>
        <p>New arrivals, restocks and member-only offers — straight to your inbox. No spam, ever.</p>
      </div>
      <form class="newsletter-form" data-newsletter>
        <input type="email" required placeholder="Your email address" aria-label="Email address" />
        <button class="btn btn-green" type="submit">Subscribe</button>
      </form>
    </div>
  </section>
  <footer class="footer">
    <div class="container footer-inner">
      <div class="footer-brand">
        <a href="index.html" class="logo logo-stacked" aria-label="${STORE.name}">
          <svg class="logo-mark"><use href="#logo-mark"/></svg>
          <span class="logo-name">AuraGlow</span><span class="logo-sub">Cosmetics</span><span class="logo-script">By Dasi</span>
        </a>
        <p>Authentic skincare and body care from the brands you trust, delivered across Sri Lanka.</p>
        <div class="socials">
          <a href="${STORE.social.instagram}" aria-label="Instagram">${icon("insta")}</a>
          <a href="${STORE.social.facebook}" aria-label="Facebook">${icon("fb")}</a>
          <a href="${STORE.social.tiktok}" aria-label="TikTok">${icon("tiktok")}</a>
          <a href="${waLink("Hi AuraGlow!")}" target="_blank" rel="noopener" aria-label="WhatsApp">${icon("whatsapp")}</a>
        </div>
      </div>
      <div class="footer-cols">
        <div><h4>Shop</h4>
          <a href="shop.html">Shop All</a><a href="shop.html?cat=skincare">Skincare</a><a href="shop.html?cat=serum">Serums &amp; Toners</a><a href="shop.html?cat=body">Body Care</a><a href="shop.html?cat=lip">Lip Care</a>
        </div>
        <div><h4>Customer Care</h4>
          <a href="track.html">Track My Order</a><a href="help.html#faq">FAQs</a><a href="help.html#shipping">Shipping &amp; Delivery</a><a href="help.html#returns">Returns &amp; Exchanges</a><a href="cart.html">My Bag</a><a href="contact.html">Contact Us</a>
        </div>
        <div><h4>About</h4>
          <a href="about.html">Our Story</a><a href="about.html#authenticity">Authenticity Promise</a><a href="verify.html">Authenticity Check</a><a href="help.html#terms">Terms &amp; Conditions</a><a href="help.html#privacy">Privacy Policy</a>
        </div>
        <div class="footer-contact"><h4>Get in Touch</h4>
          <a href="${waLink("Hi AuraGlow!")}" target="_blank" rel="noopener">${icon("whatsapp")} ${STORE.phone}</a>
          <a href="mailto:${STORE.email}">${icon("mail")} ${STORE.email}</a>
          <span>${icon("clock")} ${STORE.hours}</span>
          <span>${icon("pin")} ${STORE.business.address || STORE.location}</span>
        </div>
      </div>
    </div>
    <div class="container footer-pay">
      <span>We accept</span>
      <span class="pay-badge">${icon("cash")} Cash on Delivery</span>
      <span class="pay-badge">Bank Transfer</span>
      <span class="pay-secure">${icon("lock")} Secure checkout</span>
    </div>
    <div class="footer-bar">© ${new Date().getFullYear()} ${STORE.name}. All Rights Reserved.${STORE.business.brNumber ? ` <span class="sep">|</span> Reg. No. ${esc(STORE.business.brNumber)}` : ""}${STORE.business.since ? ` <span class="sep">|</span> Since ${esc(STORE.business.since)}` : ""} <span class="sep">|</span> ${STORE.domain}<span class="footer-credit">Web development by <a href="https://webdevelopment.lk/" target="_blank" rel="noopener">webdevelopment.lk</a> <span class="sep">|</span> SEO by <a href="https://seoservice.lk/" target="_blank" rel="noopener">seoservice.lk</a></span></div>
  </footer>

  <a class="wa-float" href="${waLink("Hi AuraGlow! I have a question about a product.")}" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp">
    ${icon("whatsapp")}<span>Need help? Chat with us</span>
  </a>

  <div class="drawer-overlay" data-cart-close></div>
  <aside class="drawer" id="cartDrawer" aria-label="Shopping bag" aria-hidden="true">
    <div class="drawer-head">
      <h2>Your Bag <span data-cart-count-text></span></h2>
      <button class="icon-btn" data-cart-close aria-label="Close bag">${icon("close")}</button>
    </div>
    <div class="drawer-body" id="drawerBody"></div>
    <div class="drawer-foot" id="drawerFoot"></div>
  </aside>
  <div class="toast" id="toast" role="status" aria-live="polite"></div>`;
}

/* ---------- trust blocks (reused on several pages) ---------- */
function guaranteesHTML() {
  const g = [
    ["shield", "Authenticity Guarantee", "If a product you buy from us is ever proven not genuine, we refund you in full — no questions asked."],
    ["truck", "Safe Delivery Promise", "Damaged or leaking on arrival? Send us a photo within 48 hours and we'll replace it free."],
    STORE.minShelfLifeMonths ? ["clock", "Freshness Promise", `Every product arrives with at least ${STORE.minShelfLifeMonths} months before its expiry date.`] : null,
    ["cash", "Pay on Delivery", "No advance payment needed. Check your parcel and pay the courier when it arrives."],
  ].filter(Boolean);
  return `<div class="guarantees">${g.map(([i, t, d]) => `
    <div class="guarantee">${icon(i)}<h3>${t}</h3><p>${d}</p></div>`).join("")}</div>`;
}

function howToOrderHTML() {
  const steps = [
    ["bag", "Choose your products", "Add to bag on our website — or simply send us a message on WhatsApp."],
    ["chat", "We confirm with you", `We'll message or call you within ${STORE.confirmWithinHours} hours to confirm your order and address.`],
    ["truck", "Packed & dispatched", `Sealed, carefully packed and sent by courier — delivered in ${STORE.deliveryDays}.`],
    ["cash", "Pay when it arrives", "Pay the courier in cash on delivery, or by bank transfer if you prefer."],
  ];
  return `<ol class="how-steps">${steps.map(([i, t, d], n) => `
    <li><span class="how-icon">${icon(i)}<b>${n + 1}</b></span><h3>${t}</h3><p>${d}</p></li>`).join("")}</ol>`;
}

function statsHTML() {
  const s = STORE.stats, items = [];
  if (s.happyCustomers) items.push([`${s.happyCustomers.toLocaleString("en-US")}+`, "Happy customers"]);
  if (s.ordersDelivered) items.push([`${s.ordersDelivered.toLocaleString("en-US")}+`, "Orders delivered"]);
  if (s.averageRating) items.push([`${s.averageRating} ★`, "Average customer rating"]);
  if (s.districtsServed) items.push([s.districtsServed, "Districts we deliver to"]);
  if (STORE.business.since) items.push([STORE.business.since, "Serving customers since"]);
  if (items.length < 2) return "";
  return `<div class="stats">${items.map(([n, l]) => `<div><strong>${n}</strong><span>${l}</span></div>`).join("")}</div>`;
}

/* ---------- free-shipping meter ---------- */
function shipMeter(subtotalAfterDiscount) {
  const left = STORE.freeShippingOver - subtotalAfterDiscount;
  const pct = Math.min(100, (subtotalAfterDiscount / STORE.freeShippingOver) * 100);
  return `<div class="ship-meter">
    <p>${left > 0 ? `You're <strong>${fmt(left)}</strong> away from <strong>free delivery</strong>` : `${icon("check")} You've unlocked <strong>free delivery!</strong>`}</p>
    <div class="ship-bar"><span style="width:${pct}%"></span></div>
  </div>`;
}

/* ---------- cart drawer ---------- */
function renderDrawer() {
  const body = $("#drawerBody"); if (!body) return;
  const lines = Cart.lines(); const t = Cart.totals();
  $$("[data-cart-count-text]").forEach((e) => (e.textContent = `(${Cart.count()})`));
  if (!lines.length) {
    body.innerHTML = `<div class="drawer-empty">${icon("bag")}<p>Your bag is empty</p><a href="shop.html" class="btn btn-green">Start Shopping</a></div>`;
    $("#drawerFoot").innerHTML = "";
    return;
  }
  body.innerHTML = shipMeter(t.subtotal - t.discount) + lines.map(({ p, qty }) => `
    <div class="line">
      <a href="product.html?id=${p.id}" class="line-img"><img src="${p.images[0]}" alt="" /></a>
      <div class="line-info">
        <a href="product.html?id=${p.id}" class="line-name">${esc(fullName(p))}</a>
        <span class="line-meta">${esc(p.size)}</span>
        <div class="line-row">
          ${qtyStepper(p.id, qty)}
          <strong>${fmt(p.price * qty)}</strong>
        </div>
      </div>
      <button class="line-remove" data-remove="${p.id}" aria-label="Remove ${esc(fullName(p))}">${icon("close")}</button>
    </div>`).join("");
  $("#drawerFoot").innerHTML = `
    <div class="sum-row"><span>Subtotal</span><strong>${fmt(t.subtotal)}</strong></div>
    ${t.discount ? `<div class="sum-row disc"><span>Discount (${t.promo})</span><strong>− ${fmt(t.discount)}</strong></div>` : ""}
    <div class="sum-row"><span>Delivery</span><strong>${t.shipping ? fmt(t.shipping) : "Free"}</strong></div>
    <a href="checkout.html" class="btn btn-green btn-block">${icon("lock")} Checkout · ${fmt(t.total)}</a>
    <a href="cart.html" class="btn btn-outline btn-block">View Bag</a>
    <p class="drawer-note">${icon("shield")} 100% authentic · Cash on Delivery available</p>`;
}

function qtyStepper(id, qty) {
  return `<div class="qty" data-qty-id="${id}">
    <button data-qty="-1" aria-label="Decrease quantity">${icon("minus")}</button>
    <span aria-live="polite">${qty}</span>
    <button data-qty="1" aria-label="Increase quantity">${icon("plus")}</button>
  </div>`;
}

function openDrawer() { document.body.classList.add("drawer-open"); $("#cartDrawer").setAttribute("aria-hidden", "false"); }
function closeDrawer() { document.body.classList.remove("drawer-open"); $("#cartDrawer").setAttribute("aria-hidden", "true"); }

/* ---------- badges & toast ---------- */
function updateBadges() {
  const c = Cart.count(), w = Wish.ids().length;
  $$("[data-cart-count]").forEach((b) => { b.textContent = c; b.dataset.zero = c === 0; b.classList.remove("bump"); void b.offsetWidth; b.classList.add("bump"); });
  $$("[data-wish-count]").forEach((b) => { b.textContent = w; b.hidden = !w; });
}
let toastTimer;
function toast(msg) {
  const t = $("#toast"); t.innerHTML = msg; t.classList.add("show");
  clearTimeout(toastTimer); toastTimer = setTimeout(() => t.classList.remove("show"), 2600);
}

/* ---------- init ---------- */
function initLayout() {
  document.body.insertAdjacentHTML("afterbegin", SPRITE);
  let active = document.body.dataset.nav || "";
  const cat = new URLSearchParams(location.search).get("cat");
  if (active === "shop" && cat) active = ["body", "lip"].includes(cat) ? "body" : "skincare";
  $("#site-header").outerHTML = headerHTML(active);
  $("#site-footer").outerHTML = footerHTML();
  updateBadges(); renderDrawer();

  // rotating topbar
  const msgs = $$(".topbar-msgs span"); let mi = 0;
  setInterval(() => { msgs[mi].classList.remove("on"); mi = (mi + 1) % msgs.length; msgs[mi].classList.add("on"); }, 4000);

  // mobile menu
  const toggle = $(".menu-toggle"), nav = $(".nav");
  toggle.addEventListener("click", () => {
    const open = nav.classList.toggle("open");
    toggle.classList.toggle("open", open); toggle.setAttribute("aria-expanded", String(open));
  });

  // search + live suggestions
  const panel = $("#searchPanel"), input = $("input", panel), sug = $("#searchSuggest");
  $("[data-search-toggle]").addEventListener("click", () => {
    panel.classList.toggle("open"); if (panel.classList.contains("open")) setTimeout(() => input.focus(), 150);
  });
  input.addEventListener("input", () => {
    const q = input.value.trim().toLowerCase();
    if (q.length < 2) { sug.innerHTML = ""; return; }
    const hits = PRODUCTS.filter((p) => `${fullName(p)} ${p.ingredients.join(" ")} ${p.short}`.toLowerCase().includes(q)).slice(0, 4);
    sug.innerHTML = hits.length
      ? hits.map((p) => `<a href="product.html?id=${p.id}"><img src="${p.images[0]}" alt="" /><span>${esc(fullName(p))}<small>${fmt(p.price)}</small></span></a>`).join("")
      : `<p class="muted">No matches — press Search to see all results.</p>`;
  });

  // newsletter → saved on the server (Admin → Subscribers)
  $("[data-newsletter]").addEventListener("submit", async (e) => {
    e.preventDefault();
    const form = e.target, btn = $("button", form), email = $("input", form).value.trim();
    btn.disabled = true;
    try {
      await api("newsletter", { method: "POST", data: { email } });
      form.reset(); toast(`${icon("check")} Thank you! You're on the Glow List.`);
    } catch (err) { toast(esc(err.message)); }
    btn.disabled = false;
  });

  // global delegated clicks
  document.addEventListener("click", (e) => {
    const add = e.target.closest("[data-add]");
    if (add) {
      const p = getProduct(add.dataset.add);
      if (Cart.add(p.id, 1)) {
        toast(`${icon("check")} Added <strong>${esc(fullName(p))}</strong> · <a href="#" data-cart-open>View bag</a>`);
        add.classList.add("added");
        setTimeout(() => add.classList.remove("added"), 1200);
      }
      return;
    }
    const wish = e.target.closest("[data-wish]");
    if (wish) {
      e.preventDefault();
      const on = Wish.toggle(wish.dataset.wish);
      toast(on ? `${icon("heart")} Saved to your <a href="wishlist.html">wishlist</a>` : "Removed from wishlist");
      return;
    }
    if (e.target.closest("[data-cart-open]")) { e.preventDefault(); openDrawer(); return; }
    if (e.target.closest("[data-cart-close]")) { closeDrawer(); return; }
    const rm = e.target.closest("[data-remove]");
    if (rm) { Cart.remove(rm.dataset.remove); return; }
    const q = e.target.closest("[data-qty]");
    if (q) {
      const wrap = q.closest("[data-qty-id]");
      if (wrap && wrap.dataset.qtyId) {
        const id = wrap.dataset.qtyId; Cart.setQty(id, (Cart.items()[id] || 0) + +q.dataset.qty);
      }
    }
  });
  document.addEventListener("keydown", (e) => { if (e.key === "Escape") closeDrawer(); });

  // sticky header shadow
  const header = $(".header");
  addEventListener("scroll", () => header.classList.toggle("scrolled", scrollY > 10), { passive: true });
}

initLayout();
