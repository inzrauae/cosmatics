/* Checkout page
   Orders are sent to the Laravel backend (POST api/orders), which re-checks
   prices, stock and promo codes and saves the order (see Admin → Orders).
   A copy of the order number + phone is kept in this browser so the
   Track Order page can fill them in automatically.                        */
(() => {
  const root = $("#coRoot");

  function summaryHTML() {
    const t = Cart.totals();
    return `
    <aside class="summary">
      <h2>Your Order</h2>
      <div class="mini-lines">
        ${Cart.lines().map(({ p, qty }) => `
        <div class="mini-line">
          <span class="im"><img src="${p.images[0]}" alt="" /><b>${qty}</b></span>
          <span>${esc(fullName(p))}<br/><span class="muted" style="font-size:.82rem">${esc(p.size)}</span></span>
          <strong>${fmt(p.price * qty)}</strong>
        </div>`).join("")}
      </div>
      <div class="sum-row" style="margin-top:6px"><span>Subtotal</span><strong>${fmt(t.subtotal)}</strong></div>
      ${t.discount ? `<div class="sum-row disc"><span>Discount (${t.promo})</span><strong>− ${fmt(t.discount)}</strong></div>` : ""}
      <div class="sum-row"><span>Delivery</span><strong>${t.shipping ? fmt(t.shipping) : "Free"}</strong></div>
      <div class="sum-row total"><span>Total</span><strong>${fmt(t.total)}</strong></div>
      <p class="secure-note">${icon("lock")} Your details are only used to deliver your order</p>
      <a href="cart.html" class="arrow-link" style="justify-self:center">Edit bag</a>
    </aside>
    <aside class="next-box">
      <h3>What happens next?</h3>
      <ol>
        <li><b>1</b><span>We'll contact you within <strong>${STORE.confirmWithinHours} hours</strong> to confirm your order.</span></li>
        <li><b>2</b><span>Your products are checked, sealed and packed with care.</span></li>
        <li><b>3</b><span>Delivered by courier in <strong>${STORE.deliveryDays}</strong>.</span></li>
        <li><b>4</b><span>Pay the courier on delivery — nothing to pay now.</span></li>
      </ol>
      <p>${icon("return")} Damaged or wrong item? Free replacement. <a class="arrow-link" href="help.html#returns" target="_blank">Policy</a></p>
      <p>${icon("chat")} Questions? <a class="arrow-link" target="_blank" rel="noopener" href="${waLink("Hi AuraGlow! I have a question before I place my order.")}">Chat with us</a></p>
    </aside>`;
  }

  function formHTML() {
    const t = Cart.totals();
    return `
    <div class="checkout-layout">
      <form id="coForm" novalidate>
        <div class="co-card">
          <h2><span class="n">1</span> Contact</h2>
          <div class="form-grid">
            <div class="field"><label for="fName">Full name <span class="req">*</span></label><input id="fName" autocomplete="name" required /><span class="err">Please enter your name</span></div>
            <div class="field"><label for="fPhone">Mobile number <span class="req">*</span></label><input id="fPhone" type="tel" autocomplete="tel" placeholder="07X XXX XXXX" required /><span class="err">Enter a valid Sri Lankan mobile number</span></div>
            <div class="field full"><label for="fEmail">Email <span class="muted">(for order updates — optional)</span></label><input id="fEmail" type="email" autocomplete="email" /><span class="err">Enter a valid email</span></div>
          </div>
        </div>

        <div class="co-card">
          <h2><span class="n">2</span> Delivery address</h2>
          <div class="form-grid">
            <div class="field full"><label for="fAddr">Address <span class="req">*</span></label><input id="fAddr" autocomplete="street-address" placeholder="House no, street" required /><span class="err">Please enter your address</span></div>
            <div class="field"><label for="fCity">City / Town <span class="req">*</span></label><input id="fCity" autocomplete="address-level2" required /><span class="err">Please enter your city</span></div>
            <div class="field"><label for="fDistrict">District <span class="req">*</span></label>
              <select id="fDistrict" required><option value="">Select district</option>${DISTRICTS.map((d) => `<option>${d}</option>`).join("")}</select><span class="err">Please select your district</span></div>
            <div class="field full"><label for="fNotes">Order notes <span class="muted">(optional)</span></label><textarea id="fNotes" placeholder="Landmark, delivery instructions…" style="min-height:80px"></textarea></div>
          </div>
          <div style="margin-top:16px">
            <label class="radio-card"><input type="radio" name="ship" checked />
              <span><strong>Standard island-wide delivery</strong><span class="rc-sub">${STORE.deliveryDays} via courier</span></span>
              <span class="rc-right">${t.shipping ? fmt(t.shipping) : "Free"}</span></label>
          </div>
        </div>

        <div class="co-card">
          <h2><span class="n">3</span> Payment</h2>
          <label class="radio-card"><input type="radio" name="pay" value="Cash on Delivery" checked />
            <span><strong>Cash on Delivery</strong><span class="rc-sub">Pay in cash when your order arrives</span></span>
            <span class="rc-right">${icon("cash")}</span></label>
          <label class="radio-card"><input type="radio" name="pay" value="Bank Transfer" />
            <span><strong>Bank Transfer</strong><span class="rc-sub">We'll dispatch once payment is confirmed</span></span>
            <span class="rc-right">${icon("lock")}</span></label>
          <div class="bank-box" id="bankBox">
            <strong>Transfer to:</strong>
            <dl><dt>Bank</dt><dd>${esc(STORE.bank.bank)} — ${esc(STORE.bank.branch)}</dd>
                <dt>Account name</dt><dd>${esc(STORE.bank.accountName)}</dd>
                <dt>Account no.</dt><dd>${esc(STORE.bank.accountNo)}</dd></dl>
            <p class="muted" style="margin-top:8px">Use your order number as the reference and send the receipt to us on WhatsApp.</p>
          </div>
        </div>

        <input type="text" name="website" id="fWebsite" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;opacity:0" />
        <label class="opt" style="margin-bottom:16px"><input type="checkbox" id="fAgree" required /> I agree to the&nbsp;<a class="arrow-link" href="help.html#terms" target="_blank">terms</a>&nbsp;and&nbsp;<a class="arrow-link" href="help.html#returns" target="_blank">returns policy</a></label>
        <button class="btn btn-green btn-lg btn-block" type="submit" id="placeBtn">${icon("lock")} Place Order · ${fmt(t.total)}</button>
        <p class="secure-note" style="margin-top:12px">${icon("shield")} 100% authentic products · No payment taken online</p>
      </form>
      <div class="co-side">${summaryHTML()}</div>
    </div>`;
  }

  function validate(form) {
    let ok = true, first = null;
    $$(".field", form).forEach((f) => {
      const el = $("input, select, textarea", f); if (!el) return;
      let bad = !el.checkValidity() || (el.required && !el.value.trim());
      if (el.id === "fPhone") bad = !/^(\+?94|0)?7\d{8}$/.test(el.value.replace(/[\s-]/g, ""));
      f.classList.toggle("invalid", bad);
      if (bad && !first) first = el;
      ok = ok && !bad;
    });
    if (!$("#fAgree").checked) { ok = false; toast("Please accept the terms to continue"); }
    if (first) first.focus();
    return ok;
  }

  async function submitOrder(payload) {
    const { order } = await api("orders", { method: "POST", data: payload });
    // Remember on this device so track.html can pre-fill the phone number.
    const mine = store.get("ag-orders", []); mine.push({ no: order.no, phone: order.customer.phone, date: order.date });
    store.set("ag-orders", mine.slice(-20));
    return order;
  }

  function successHTML(o) {
    const msg = [
      `Hi AuraGlow! I just placed order ${o.no}.`,
      ...o.items.map((i) => `• ${i.name} (${i.size}) × ${i.qty} — ${fmt(i.price * i.qty)}`),
      `Total: ${fmt(o.totals.total)} (${o.payment})`,
      `Name: ${o.customer.name}`, `Phone: ${o.customer.phone}`,
      `Address: ${o.customer.address}, ${o.customer.city}, ${o.customer.district}`,
      o.customer.notes ? `Notes: ${o.customer.notes}` : "",
    ].filter(Boolean).join("\n");
    return `
    <div class="success">
      <div class="success-icon">${icon("check")}</div>
      <h1>Thank you, ${esc(o.customer.name.split(" ")[0])}!</h1>
      <p style="margin-top:6px">Please save your order number — you'll need it to track your order.</p>
      <div class="order-no">Order ${o.no}</div>
      <p>Your order total is <strong>${fmt(o.totals.total)}</strong> — payment by <strong>${o.payment}</strong>.</p>
      <p style="margin-top:10px">We've received your order and will contact you within <strong>${STORE.confirmWithinHours} hours</strong> to confirm it.${o.customer.email ? ` A confirmation has been sent to <strong>${esc(o.customer.email)}</strong>.` : ""} Want a faster reply? Send it to us on WhatsApp too.</p>
      ${o.payment === "Bank Transfer" ? `<p style="margin-top:10px">Please transfer to <strong>${esc(STORE.bank.accountName)} · ${esc(STORE.bank.accountNo)}</strong> (${esc(STORE.bank.bank)}) using <strong>${o.no}</strong> as the reference.</p>` : ""}
      <div class="btn-row">
        <a class="btn btn-wa btn-lg" target="_blank" rel="noopener" href="${waLink(msg)}">${icon("whatsapp")} Confirm on WhatsApp</a>
        <a class="btn btn-outline btn-lg" href="track.html?order=${o.no}">Track this order</a>
      </div>
    </div>`;
  }

  function render() {
    if (!Cart.lines().length) {
      root.innerHTML = `<div class="empty-state" style="margin-bottom:70px"><h3>Your bag is empty</h3><p>Add some products before checking out.</p><a class="btn btn-green" href="shop.html">Shop Now</a></div>`;
      return;
    }
    root.innerHTML = formHTML();
    const form = $("#coForm");
    form.addEventListener("change", (e) => {
      if (e.target.name === "pay") $("#bankBox").classList.toggle("show", e.target.value === "Bank Transfer");
    });
    form.addEventListener("input", (e) => { const f = e.target.closest(".field"); if (f) f.classList.remove("invalid"); });
    let busy = false;
    form.addEventListener("submit", async (e) => {
      e.preventDefault();
      if (busy || !validate(form)) return;
      const payload = {
        name: $("#fName").value.trim(), phone: $("#fPhone").value.trim(), email: $("#fEmail").value.trim(),
        address: $("#fAddr").value.trim(), city: $("#fCity").value.trim(), district: $("#fDistrict").value, notes: $("#fNotes").value.trim(),
        payment: $('input[name="pay"]:checked').value,
        promo: Cart.totals().promo,
        items: Cart.lines().map(({ p, qty }) => ({ id: p.id, qty })),
        website: $("#fWebsite").value,
      };
      const btn = $("#placeBtn"), label = btn.innerHTML;
      busy = true; btn.disabled = true; btn.innerHTML = "Placing your order…";
      let order;
      try {
        order = await submitOrder(payload);
      } catch (err) {
        busy = false; btn.disabled = false; btn.innerHTML = label;
        const stockIssue = err.status === 422 && err.body && err.body.errors && err.body.errors.items;
        if (!err.status) toast("We couldn't reach the shop — please check your connection and try again.");
        else toast(esc(err.message) + (stockIssue ? ` <a href="cart.html">Update bag</a>` : ""));
        return;
      }
      document.removeEventListener("cart:change", render);
      Cart.clear();
      $("#steps").innerHTML = `<span class="done"><b>1</b> Bag</span><i></i><span class="done"><b>2</b> Details &amp; Payment</span><i></i><span class="now"><b>3</b> Confirmation</span>`;
      root.innerHTML = successHTML(order);
      scrollTo({ top: 0, behavior: "smooth" });
    });
  }

  document.addEventListener("cart:change", render);
  render();
})();
