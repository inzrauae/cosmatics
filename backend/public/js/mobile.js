/* =================================================================
   AuraGlow — app-like mobile experience
   (bottom tab bar, hide-on-scroll header, sticky buy bars,
    bottom sheets, full-screen search, install prompt, PWA)
   ================================================================= */
(() => {
  const mq = matchMedia("(max-width: 768px)");
  const page = location.pathname.split("/").pop() || "index.html";
  const isPage = (p) => page === p;

  /* ---------- extra icons ---------- */
  document.body.insertAdjacentHTML("afterbegin", `<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>
    <symbol id="i-home" viewBox="0 0 24 24"><path d="M3.5 10.5 12 4l8.5 6.5V20a1 1 0 0 1-1 1H15v-6h-6v6H4.5a1 1 0 0 1-1-1v-9.5Z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></symbol>
    <symbol id="i-grid" viewBox="0 0 24 24"><rect x="4" y="4" width="7" height="7" rx="1.6" fill="none" stroke="currentColor" stroke-width="1.7"/><rect x="13" y="4" width="7" height="7" rx="1.6" fill="none" stroke="currentColor" stroke-width="1.7"/><rect x="4" y="13" width="7" height="7" rx="1.6" fill="none" stroke="currentColor" stroke-width="1.7"/><rect x="13" y="13" width="7" height="7" rx="1.6" fill="none" stroke="currentColor" stroke-width="1.7"/></symbol>
    <symbol id="i-download" viewBox="0 0 24 24"><path d="M12 4v11m-4.5-4.5L12 15l4.5-4.5M5 19h14" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  </defs></svg>`);

  /* ---------- bottom tab bar ---------- */
  const tab = (href, ic, label, extra = "", active = false) =>
    `<a href="${href}" class="tab ${active ? "on" : ""}" ${extra}><span class="tab-ic">${icon(ic)}</span><span>${label}</span></a>`;
  document.body.insertAdjacentHTML("beforeend", `
    <nav class="tabbar" aria-label="App navigation">
      ${tab("index.html", "home", "Home", "", isPage("index.html"))}
      ${tab("shop.html", "grid", "Shop", "", isPage("shop.html") || isPage("product.html"))}
      <a href="${waLink("Hi AuraGlow! I have a question.")}" class="tab tab-chat" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp">
        <span class="chat-bubble">${icon("whatsapp")}<i class="chat-dot"></i></span>
        <span class="chat-status">Chat</span>
      </a>
      ${tab("wishlist.html", "heart", "Wishlist", "", isPage("wishlist.html")).replace("</span><span>Wishlist", `<b class="tab-badge" data-wish-count hidden>0</b></span><span>Wishlist`)}
      ${tab("cart.html", "bag", "Bag", "data-tab-bag", isPage("cart.html") || isPage("checkout.html")).replace("</span><span>Bag", `<b class="tab-badge" data-cart-count>0</b></span><span>Bag`)}
    </nav>`);
  document.body.classList.add("has-tabbar");
  updateBadges();

  // Bag tab opens the bottom-sheet bag (except when already on bag/checkout)
  $("[data-tab-bag]").addEventListener("click", (e) => {
    if (!mq.matches || isPage("cart.html") || isPage("checkout.html")) return;
    e.preventDefault(); openDrawer();
  });

  /* ---------- full-screen search ---------- */
  const panel = $("#searchPanel");
  panel.insertAdjacentHTML("afterbegin", `<div class="msearch-head"><strong>Search</strong><button class="icon-btn" data-msearch-close aria-label="Close search">${icon("close")}</button></div>`);
  const popular = ["Niacinamide", "CeraVe", "Vitamin C", "Serum", "Cleanser", "Lip balm", "Dark spots"];
  $(".search-form", panel).insertAdjacentHTML("afterend", `<div class="container msearch-popular"><span>Popular</span>${popular.map((p) => `<a href="shop.html?q=${encodeURIComponent(p)}">${p}</a>`).join("")}</div>`);
  // The header's backdrop blur traps fixed children, so on phones the search sheet lives on <body>.
  const home = panel.parentElement, placeSearch = () => (mq.matches ? document.body : home).appendChild(panel);
  placeSearch(); mq.addEventListener("change", placeSearch);
  const openSearch = () => { panel.classList.add("open"); document.body.classList.add("search-open"); setTimeout(() => $("input", panel).focus(), 200); };
  const closeSearch = () => { panel.classList.remove("open"); document.body.classList.remove("search-open"); };
  // Header magnifier opens the full-screen search on phones (runs before layout.js's own toggle)
  document.addEventListener("click", (e) => {
    if (!mq.matches || !e.target.closest("[data-search-toggle]")) return;
    e.preventDefault(); e.stopPropagation(); openSearch();
  }, true);

  /* ---------- WhatsApp chat tab: online / away status ---------- */
  function updateChatStatus() {
    const h = STORE.onlineHours; if (!h) return;
    // Sri Lanka is UTC+5:30 — compute local shop time regardless of the visitor's timezone
    const now = new Date(Date.now() + (330 + new Date().getTimezoneOffset()) * 60000);
    const hr = now.getHours() + now.getMinutes() / 60;
    const online = h.days.includes(now.getDay()) && hr >= h.open && hr < h.close;
    const t = $(".tab-chat");
    t.classList.toggle("online", online);
    $(".chat-status", t).textContent = online ? "Online" : "Chat";
    t.setAttribute("aria-label", online ? "Chat with us on WhatsApp — we're online" : "Leave us a WhatsApp message — we'll reply when we're back");
    t.title = online ? "We're online — chat now" : `We're away · ${STORE.hours}`;
  }
  updateChatStatus(); setInterval(updateChatStatus, 60000);
  $("[data-msearch-close]").addEventListener("click", closeSearch);
  document.addEventListener("keydown", (e) => { if (e.key === "Escape") closeSearch(); });

  /* ---------- hide header on scroll down, show on scroll up ---------- */
  let lastY = scrollY, ticking = false;
  addEventListener("scroll", () => {
    if (ticking) return; ticking = true;
    requestAnimationFrame(() => {
      const y = scrollY;
      if (mq.matches && !document.body.classList.contains("drawer-open")) {
        if (y > 140 && y > lastY + 6) document.body.classList.add("hdr-hidden");
        else if (y < lastY - 6 || y < 140) document.body.classList.remove("hdr-hidden");
      }
      lastY = y; ticking = false;
    });
  }, { passive: true });

  /* ---------- swipe-down to close bottom sheets ---------- */
  function swipeToClose(sheet, handle, close) {
    let startY = null, dy = 0;
    handle.addEventListener("touchstart", (e) => { if (!mq.matches) return; startY = e.touches[0].clientY; sheet.style.transition = "none"; }, { passive: true });
    handle.addEventListener("touchmove", (e) => { if (startY === null) return; dy = Math.max(0, e.touches[0].clientY - startY); sheet.style.transform = `translateY(${dy}px)`; }, { passive: true });
    handle.addEventListener("touchend", () => {
      if (startY === null) return;
      sheet.style.transition = ""; sheet.style.transform = "";
      if (dy > 90) close();
      startY = null; dy = 0;
    });
  }
  const drawer = $("#cartDrawer");
  $(".drawer-head", drawer).insertAdjacentHTML("beforebegin", `<div class="sheet-handle" aria-hidden="true"><span></span></div>`);
  swipeToClose(drawer, $(".sheet-handle", drawer), closeDrawer);
  swipeToClose(drawer, $(".drawer-head", drawer), closeDrawer);
  const filters = $(".filters-panel");
  if (filters) {
    filters.insertAdjacentHTML("afterbegin", `<div class="sheet-handle" aria-hidden="true"><span></span></div>`);
    filters.insertAdjacentHTML("beforeend", `<button class="btn btn-green btn-block filters-apply" data-filters-close>Show results</button>`);
    swipeToClose(filters, $(".sheet-handle", filters), () => document.body.classList.remove("filters-open"));
  }

  /* ---------- haptic feedback ---------- */
  document.addEventListener("click", (e) => {
    if (e.target.closest("[data-add], [data-wish], #addBtn, .sticky-buy .btn") && navigator.vibrate) navigator.vibrate(12);
  });

  /* ---------- shop: quick category chips ---------- */
  if (isPage("shop.html")) {
    const cur = new URLSearchParams(location.search).get("cat") || "all";
    const chips = [["all", "All"], ...Object.entries(CATEGORIES).map(([k, v]) => [k, v.label])];
    $(".shop-toolbar").insertAdjacentHTML("beforebegin", `<div class="mchips" role="navigation" aria-label="Categories">${chips.map(([k, l]) =>
      `<a href="shop.html${k === "all" ? "" : "?cat=" + k}" class="${k === cur ? "on" : ""}">${l}</a>`).join("")}</div>`);
    const row = $(".mchips"), on = $(".mchips .on");
    if (on) row.scrollLeft = on.offsetLeft - (row.clientWidth - on.offsetWidth) / 2;
  }

  /* ---------- sticky bars: show/hide on scroll ---------- */
  function watchSticky(test) {
    let raf = 0;
    const check = () => { raf = 0; document.body.classList.toggle("show-sticky", mq.matches && test()); };
    const queue = () => { if (!raf) raf = requestAnimationFrame(check); };
    addEventListener("scroll", queue, { passive: true });
    addEventListener("resize", queue);
    check();
  }

  /* ---------- product: sticky add-to-bag bar ---------- */
  const addBtn = $("#addBtn");
  if (addBtn) {
    const p = getProduct(new URLSearchParams(location.search).get("id")) || PRODUCTS[0];
    document.body.insertAdjacentHTML("beforeend", `
      <div class="sticky-buy" id="stickyBuy">
        <img src="${p.images[0]}" alt="" />
        <div class="sb-info"><span>${esc(p.name)}</span><strong>${fmt(p.price)}</strong></div>
        <button class="btn btn-green" ${addBtn.disabled ? "disabled" : ""}>${icon("bag")} ${addBtn.disabled ? "Sold out" : "Add to Bag"}</button>
      </div>`);
    $("#stickyBuy .btn").addEventListener("click", () => addBtn.click());
    watchSticky(() => $(".pdp-buy").getBoundingClientRect().bottom < 0);
    document.body.classList.add("page-product");
  }

  /* ---------- checkout: sticky place-order bar ---------- */
  function wireCheckoutBar() {
    const submit = $("#coForm button[type=submit]");
    if (!submit || $("#stickyOrder")) return;
    document.body.insertAdjacentHTML("beforeend", `
      <div class="sticky-buy" id="stickyOrder">
        <div class="sb-info"><span>Total · pay on delivery</span><strong>${fmt(Cart.totals().total)}</strong></div>
        <button class="btn btn-green">${icon("lock")} Place Order</button>
      </div>`);
    $("#stickyOrder .btn").addEventListener("click", () => $("#coForm").requestSubmit());
    watchSticky(() => { const s = $("#coForm button[type=submit]"); return !!s && s.getBoundingClientRect().top > innerHeight; });
  }
  if (isPage("checkout.html")) {
    wireCheckoutBar();
    new MutationObserver(() => {
      if (!$("#coForm")) { document.body.classList.remove("show-sticky"); $("#stickyOrder")?.remove(); }
      else wireCheckoutBar();
    }).observe($("#coRoot"), { childList: true });
  }

  /* ---------- footer: collapsible sections ---------- */
  $$(".footer-cols > div").forEach((col) => {
    const h = $("h4", col); if (!h) return;
    h.setAttribute("role", "button"); h.tabIndex = 0;
    h.insertAdjacentHTML("beforeend", icon("chev", "fchev"));
    const toggle = () => { if (mq.matches) col.classList.toggle("open"); };
    h.addEventListener("click", toggle);
    h.addEventListener("keydown", (e) => { if (e.key === "Enter" || e.key === " ") { e.preventDefault(); toggle(); } });
  });

  /* ---------- better mobile keyboards ---------- */
  $$('input[type="tel"]').forEach((i) => i.setAttribute("inputmode", "tel"));
  $$('input[type="email"]').forEach((i) => i.setAttribute("inputmode", "email"));
  $$('input[type="number"]').forEach((i) => i.setAttribute("inputmode", "numeric"));
  $$('input[type="search"]').forEach((i) => i.setAttribute("enterkeyhint", "search"));

  /* ---------- install as app ---------- */
  let deferred = null;
  const dismissed = () => store.get("ag-install-dismissed", 0) > Date.now() - 7 * 864e5;
  addEventListener("beforeinstallprompt", (e) => {
    e.preventDefault(); deferred = e;
    if (!mq.matches || dismissed()) return;
    document.body.insertAdjacentHTML("beforeend", `
      <div class="install-bar" id="installBar">
        <img src="icons/icon-192.png" alt="" />
        <div><strong>Get the AuraGlow app</strong><span>Faster shopping, right from your home screen</span></div>
        <button class="btn btn-green btn-sm" id="installYes">Install</button>
        <button class="icon-btn" id="installNo" aria-label="Dismiss">${icon("close")}</button>
      </div>`);
    $("#installYes").addEventListener("click", async () => { $("#installBar").remove(); deferred.prompt(); await deferred.userChoice; deferred = null; });
    $("#installNo").addEventListener("click", () => { $("#installBar").remove(); store.set("ag-install-dismissed", Date.now()); });
  });

  if ("serviceWorker" in navigator && location.protocol.startsWith("http")) {
    addEventListener("load", () => navigator.serviceWorker.register("sw.js").catch(() => {}));
  }
})();
