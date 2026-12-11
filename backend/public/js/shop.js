/* Shop / listing page */
(() => {
  const params = new URLSearchParams(location.search);
  const state = {
    cat: params.get("cat") || "all",
    brands: params.getAll("brand"),
    q: params.get("q") || "",
    min: "", max: "", stock: false,
    sort: "featured",
  };
  if (state.cat === "skincare" || state.cat === "body") document.body.dataset.nav = state.cat;

  const brands = [...new Set(PRODUCTS.map((p) => p.brand))];
  const catKeys = ["all", ...Object.keys(CATEGORIES)];
  const countCat = (k) => (k === "all" ? PRODUCTS.length : PRODUCTS.filter((p) => p.cat.includes(k)).length);

  function renderFilters() {
    $("#fCat").innerHTML = catKeys.map((k) => `
      <label class="opt"><input type="radio" name="cat" value="${k}" ${state.cat === k ? "checked" : ""}/>
      ${k === "all" ? "All products" : CATEGORIES[k].label}<span class="count">${countCat(k)}</span></label>`).join("");
    $("#fBrand").innerHTML = brands.map((b) => `
      <label class="opt"><input type="checkbox" name="brand" value="${esc(b)}" ${state.brands.includes(b) ? "checked" : ""}/>
      ${esc(b)}<span class="count">${PRODUCTS.filter((p) => p.brand === b).length}</span></label>`).join("");
  }

  function filtered() {
    const q = state.q.trim().toLowerCase();
    let list = PRODUCTS.filter((p) =>
      (state.cat === "all" || p.cat.includes(state.cat)) &&
      (!state.brands.length || state.brands.includes(p.brand)) &&
      (!q || `${fullName(p)} ${p.short} ${p.ingredients.join(" ")} ${p.skin.join(" ")}`.toLowerCase().includes(q)) &&
      (state.min === "" || p.price >= +state.min) &&
      (state.max === "" || p.price <= +state.max) &&
      (!state.stock || p.stock > 0));
    const s = state.sort;
    if (s === "price-asc") list = [...list].sort((a, b) => a.price - b.price);
    if (s === "price-desc") list = [...list].sort((a, b) => b.price - a.price);
    if (s === "name") list = [...list].sort((a, b) => fullName(a).localeCompare(fullName(b)));
    return list;
  }

  function render() {
    const list = filtered();
    $("#shopGrid").innerHTML = list.map(productCard).join("");
    $("#shopEmpty").hidden = list.length > 0;
    $("#resultCount").textContent = `${list.length} product${list.length === 1 ? "" : "s"}`;

    // heading
    let title = "Shop All", desc = "Authentic skincare and body care from the brands you trust.";
    if (state.cat !== "all") { title = CATEGORIES[state.cat].label; desc = CATEGORIES[state.cat].desc; }
    if (state.brands.length === 1 && state.cat === "all") { title = state.brands[0]; desc = `100% authentic ${state.brands[0]} products, delivered across Sri Lanka.`; }
    if (state.q) { title = `Results for “${state.q}”`; desc = `${list.length} matching product${list.length === 1 ? "" : "s"}`; }
    $("#shopTitle").textContent = title; $("#crumb").textContent = title; $("#shopDesc").textContent = desc;
    document.title = `${title} | AuraGlow Cosmetics By Dasi`;

    // active chips
    const chips = [];
    if (state.cat !== "all") chips.push(["cat", CATEGORIES[state.cat].label]);
    state.brands.forEach((b) => chips.push(["brand:" + b, b]));
    if (state.q) chips.push(["q", `“${state.q}”`]);
    if (state.min !== "" || state.max !== "") chips.push(["price", `${state.min || 0} – ${state.max || "∞"}`]);
    if (state.stock) chips.push(["stock", "In stock"]);
    $("#activeFilters").innerHTML = chips.map(([k, l]) =>
      `<button class="af-chip" data-clear="${esc(k)}">${esc(l)} <svg><use href="#i-close"/></svg></button>`).join("");

    // keep URL shareable
    const u = new URLSearchParams();
    if (state.cat !== "all") u.set("cat", state.cat);
    state.brands.forEach((b) => u.append("brand", b));
    if (state.q) u.set("q", state.q);
    history.replaceState(null, "", `${location.pathname}${u.toString() ? "?" + u : ""}`);
  }

  function clearAll() {
    Object.assign(state, { cat: "all", brands: [], q: "", min: "", max: "", stock: false });
    $("#fMin").value = $("#fMax").value = ""; $("#fStock").checked = false;
    renderFilters(); render();
  }

  $(".filters-panel").addEventListener("change", (e) => {
    const t = e.target;
    if (t.name === "cat") state.cat = t.value;
    if (t.name === "brand") state.brands = $$('input[name="brand"]:checked').map((i) => i.value);
    if (t.id === "fStock") state.stock = t.checked;
    render();
  });
  ["fMin", "fMax"].forEach((id) => $("#" + id).addEventListener("input", (e) => { state[id === "fMin" ? "min" : "max"] = e.target.value; render(); }));
  $("#sort").addEventListener("change", (e) => { state.sort = e.target.value; render(); });
  $("#clearFilters").addEventListener("click", clearAll);
  $("#emptyClear").addEventListener("click", clearAll);
  $("#activeFilters").addEventListener("click", (e) => {
    const c = e.target.closest("[data-clear]"); if (!c) return;
    const k = c.dataset.clear;
    if (k === "cat") state.cat = "all";
    else if (k.startsWith("brand:")) state.brands = state.brands.filter((b) => b !== k.slice(6));
    else if (k === "q") state.q = "";
    else if (k === "price") { state.min = state.max = ""; $("#fMin").value = $("#fMax").value = ""; }
    else if (k === "stock") { state.stock = false; $("#fStock").checked = false; }
    renderFilters(); render();
  });

  // mobile filter drawer
  $("[data-filters-open]").addEventListener("click", () => document.body.classList.add("filters-open"));
  document.addEventListener("click", (e) => {
    if (e.target.closest("[data-filters-close]") || e.target.classList.contains("drawer-overlay")) document.body.classList.remove("filters-open");
  });

  renderFilters(); render();
})();
