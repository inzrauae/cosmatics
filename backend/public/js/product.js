/* Product detail page */
(() => {
  const id = new URLSearchParams(location.search).get("id");
  const p = getProduct(id) || PRODUCTS[0];
  const mainCat = p.cat[p.cat.length - 1];
  let qty = 1;

  document.title = `${fullName(p)} ${p.size} | AuraGlow Cosmetics By Dasi`;
  $('meta[name="description"]').setAttribute("content", `${fullName(p)} (${p.size}) — ${p.short} 100% authentic, delivered across Sri Lanka.`);

  $("#crumbs").innerHTML = `<a href="index.html">Home</a><span>/</span><a href="shop.html">Shop</a><span>/</span>
    <a href="shop.html?cat=${mainCat}">${CATEGORIES[mainCat].label}</a><span>/</span><span aria-current="page">${esc(fullName(p))}</span>`;

  const out = p.stock <= 0, low = !out && p.stock <= 5;
  const stockHTML = out ? `<span class="stock out">Out of stock</span>`
    : low ? `<span class="stock low">Only ${p.stock} left — order soon</span>`
    : `<span class="stock">In stock · ready to ship</span>`;

  $("#pdp").innerHTML = `
  <div class="pdp">
    <div class="pdp-gallery">
      <div class="pdp-main" id="pdpMain">
        <img src="${p.images[0]}" alt="${esc(fullName(p))}" id="pdpImg" />
        <span class="pdp-auth">${icon("shield")} 100% Authentic</span>
      </div>
      ${p.images.length > 1 ? `<div class="pdp-thumbs">${p.images.map((src, i) =>
        `<button class="${i ? "" : "on"}" data-src="${src}" aria-label="View image ${i + 1}"><img src="${src}" alt="" /></button>`).join("")}</div>` : ""}
    </div>

    <div class="pdp-info">
      <a class="pdp-brand" href="shop.html?brand=${encodeURIComponent(p.brand)}">${esc(p.brand)}</a>
      <h1>${esc(p.name)}</h1>
      <div class="pdp-meta"><span>${esc(p.size)}</span><span>·</span>${stockHTML}<span>·</span><a href="#reviews" class="arrow-link" id="reviewJump">Reviews</a></div>
      <div class="pdp-price">${fmt(p.price)}${p.compareAt ? `<s>${fmt(p.compareAt)}</s>` : ""}</div>
      <p class="pdp-tax">${p.price >= STORE.freeShippingOver ? "Includes free delivery" : `Free delivery on orders over ${fmt(STORE.freeShippingOver)}`} · <strong>Pay on delivery</strong> — no advance payment</p>
      <p class="pdp-short">${esc(p.short)}</p>
      <div class="skin-tags">${p.skin.map((s) => `<span>${esc(s)}</span>`).join("")}</div>
      <ul class="check-list">${p.benefits.map((b) => `<li>${icon("check")} ${esc(b)}</li>`).join("")}</ul>

      <div class="pdp-buy">
        <div class="qty lg" id="pdpQty">
          <button data-pqty="-1" aria-label="Decrease quantity">${icon("minus")}</button>
          <span id="qtyVal">1</span>
          <button data-pqty="1" aria-label="Increase quantity">${icon("plus")}</button>
        </div>
        <button class="btn btn-green" id="addBtn" ${out ? "disabled" : ""}>${icon("bag")} ${out ? "Out of Stock" : "Add to Bag"}</button>
        <button class="pdp-wish ${Wish.has(p.id) ? "on" : ""}" data-wish="${p.id}" aria-pressed="${Wish.has(p.id)}" aria-label="Save to wishlist">${icon("heart")}</button>
      </div>
      <div class="pdp-actions-2">
        <button class="btn btn-outline" id="buyNow" ${out ? "disabled" : ""}>Buy It Now</button>
        <a class="btn btn-wa" target="_blank" rel="noopener" href="${waLink(`Hi AuraGlow! I'd like to order: ${fullName(p)} (${p.size}) — ${fmt(p.price)}`)}">${icon("whatsapp")} Order on WhatsApp</a>
      </div>

      <div class="pdp-assure">
        <div>${icon("shield")}<p><strong>100% Authentic</strong><span>Genuine, sealed product</span></p></div>
        <div>${icon("truck")}<p><strong>Delivery in ${STORE.deliveryDays}</strong><span>Island-wide via courier</span></p></div>
        <div>${icon("cash")}<p><strong>Cash on Delivery</strong><span>Pay when it arrives</span></p></div>
        <div>${icon("return")}<p><strong>Easy returns</strong><span>Damaged or wrong item replaced</span></p></div>
      </div>

      <div class="fresh-box">
        <h3>${icon("shield")} Authenticity &amp; freshness</h3>
        <ul>
          <li>${icon("check")} Original ${esc(p.brand)} product, factory-sealed</li>
          <li>${icon("check")} Batch code and expiry checked by hand before dispatch</li>
          ${p.expiry ? `<li>${icon("check")} Current stock expiry: <strong>${esc(p.expiry)}</strong></li>`
            : STORE.minShelfLifeMonths ? `<li>${icon("check")} Delivered with at least <strong>${STORE.minShelfLifeMonths} months</strong> before expiry</li>` : ""}
          ${p.origin ? `<li>${icon("check")} Made in ${esc(p.origin)}</li>` : ""}
        </ul>
        <div class="fresh-links">
          <a class="arrow-link" target="_blank" rel="noopener" href="${waLink(`Hi AuraGlow! Could you send me a photo of the ${fullName(p)} (${p.size}) you have in stock, showing the batch code and expiry date?`)}">${icon("whatsapp")} Request a photo of the actual item</a>
          <a class="arrow-link" href="verify.html">How to spot a fake ${icon("arrow")}</a>
        </div>
      </div>

      <div class="accordion">
        <details class="acc-item" open><summary>Description ${icon("chev")}</summary><div class="acc-body"><p>${esc(p.description)}</p></div></details>
        <details class="acc-item"><summary>How to use ${icon("chev")}</summary><div class="acc-body"><p>${esc(p.howTo)}</p></div></details>
        <details class="acc-item"><summary>Key ingredients ${icon("chev")}</summary><div class="acc-body"><ul>${p.ingredients.map((i) => `<li>${esc(i)}</li>`).join("")}</ul><p class="muted" style="margin-top:8px;font-size:.88rem">Please refer to the product packaging for the full ingredient list. Patch test before first use.</p></div></details>
        <details class="acc-item"><summary>Delivery &amp; returns ${icon("chev")}</summary><div class="acc-body"><p>Delivered island-wide in ${STORE.deliveryDays}. Delivery is ${fmt(STORE.shippingFee)}, or free on orders over ${fmt(STORE.freeShippingOver)}. Cash on Delivery and bank transfer accepted. If your item arrives damaged or incorrect, contact us within 48 hours for a replacement. <a class="arrow-link" href="help.html#returns">Full policy</a></p></div></details>
      </div>
    </div>
  </div>`;

  // gallery
  const main = $("#pdpMain"), img = $("#pdpImg");
  main.addEventListener("mousemove", (e) => {
    const r = main.getBoundingClientRect();
    img.style.transformOrigin = `${((e.clientX - r.left) / r.width) * 100}% ${((e.clientY - r.top) / r.height) * 100}%`;
  });
  main.addEventListener("mouseenter", () => matchMedia("(hover: hover)").matches && main.classList.add("zoom"));
  main.addEventListener("mouseleave", () => main.classList.remove("zoom"));
  $$(".pdp-thumbs button").forEach((b) => b.addEventListener("click", () => {
    $$(".pdp-thumbs button").forEach((x) => x.classList.remove("on")); b.classList.add("on"); img.src = b.dataset.src;
  }));

  // qty + buy
  $("#pdpQty").addEventListener("click", (e) => {
    const b = e.target.closest("[data-pqty]"); if (!b) return;
    qty = Math.max(1, Math.min(p.stock || 1, qty + +b.dataset.pqty)); $("#qtyVal").textContent = qty;
  });
  $("#addBtn").addEventListener("click", () => {
    if (Cart.add(p.id, qty)) { openDrawer(); }
  });
  $("#buyNow").addEventListener("click", () => { if (Cart.add(p.id, qty)) location.href = "checkout.html"; });

  // reviews — loaded from the server; new ones wait for approval in Admin → Reviews
  const starRow = (n) => `<div class="stars" aria-label="${n} out of 5 stars">${[1, 2, 3, 4, 5].map((i) => `<svg style="${i > n ? "color:var(--line-2)" : ""}"><use href="#i-star"/></svg>`).join("")}</div>`;
  const reviewsPath = `products/${encodeURIComponent(p.id)}/reviews`;
  async function renderReviews() {
    let list = [];
    try { ({ reviews: list } = await api(reviewsPath)); } catch { /* show "no reviews" */ }
    const avg = list.length ? list.reduce((a, r) => a + r.rating, 0) / list.length : 0;
    $("#reviewJump").textContent = list.length ? `${avg.toFixed(1)} ★ (${list.length} review${list.length > 1 ? "s" : ""})` : "Write a review";
    $("#reviewSummary").innerHTML = list.length
      ? `<div class="big">${avg.toFixed(1)}</div>${starRow(Math.round(avg))}<p class="muted">Based on ${list.length} review${list.length > 1 ? "s" : ""}</p>`
      : `<div class="big">—</div>${starRow(0)}<p class="muted">No reviews yet.<br/>Bought this? Be the first to share your experience.</p>`;
    $("#reviewList").innerHTML = list.map((r) => `
      <article class="review"><header><strong>${esc(r.name)}</strong><span class="muted">${new Date(r.date).toLocaleDateString("en-GB", { day: "numeric", month: "short", year: "numeric" })}</span></header>
      ${starRow(r.rating)}${r.title ? `<h4>${esc(r.title)}</h4>` : ""}<p>${esc(r.text)}</p></article>`).join("");
  }
  $("#reviewForm").addEventListener("submit", async (e) => {
    e.preventDefault();
    const rating = +($('input[name="rating"]:checked') || {}).value;
    if (!rating) { toast("Please choose a star rating"); return; }
    const btn = $('button[type="submit"], button:not([type])', e.target); if (btn) btn.disabled = true;
    try {
      const res = await api(reviewsPath, { method: "POST", data: { rating, name: $("#rvName").value.trim(), title: $("#rvTitle").value.trim(), text: $("#rvText").value.trim() } });
      e.target.reset();
      toast(`${icon("check")} ${esc(res.message)}`);
    } catch (err) { toast(esc(err.message)); }
    if (btn) btn.disabled = false;
  });
  renderReviews();

  // related
  const related = PRODUCTS.filter((x) => x.id !== p.id && x.cat.some((c) => p.cat.includes(c)));
  const fill = PRODUCTS.filter((x) => x.id !== p.id && !related.includes(x));
  $("#related").innerHTML = [...related, ...fill].slice(0, 4).map(productCard).join("");
})();
