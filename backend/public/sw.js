/* AuraGlow service worker — offline support & fast repeat visits.
   Bump VERSION whenever you change files so customers get the update. */
const VERSION = "auraglow-v4";
const CORE = [
  "./", "index.html", "shop.html", "product.html", "cart.html", "checkout.html", "wishlist.html",
  "about.html", "contact.html", "help.html", "track.html", "verify.html",
  "styles.css", "mobile.css", "js/data.js", "js/layout.js", "js/mobile.js", "js/shop.js", "js/product.js", "js/checkout.js",
  "icons/icon-192.png",
];

self.addEventListener("install", (e) => {
  e.waitUntil(caches.open(VERSION).then((c) => c.addAll(CORE)).then(() => self.skipWaiting()));
});
self.addEventListener("activate", (e) => {
  e.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== VERSION).map((k) => caches.delete(k)))).then(() => self.clients.claim()));
});
self.addEventListener("fetch", (e) => {
  const req = e.request;
  if (req.method !== "GET") return;
  const url = new URL(req.url);
  // Live data from the Laravel backend: never cache the API or the admin panel.
  if (url.origin === location.origin && /\/(api|admin|install)(\/|$)/.test(url.pathname)) return;
  // Catalogue (prices, stock): network first so changes made in the admin show at once.
  if (url.origin === location.origin && url.pathname.endsWith("/js/data.js")) {
    e.respondWith(fetch(req).then((res) => { const copy = res.clone(); caches.open(VERSION).then((c) => c.put(req, copy)); return res; })
      .catch(() => caches.match(req)));
    return;
  }
  // Pages: network first (fresh prices/stock), fall back to cache when offline.
  if (req.mode === "navigate") {
    e.respondWith(fetch(req).then((res) => { const copy = res.clone(); caches.open(VERSION).then((c) => c.put(req, copy)); return res; })
      .catch(() => caches.match(req, { ignoreSearch: true }).then((r) => r || caches.match("index.html"))));
    return;
  }
  // Same-origin assets & images: cache first, update in background.
  if (url.origin === location.origin || url.host.includes("fonts.g")) {
    e.respondWith(caches.match(req).then((cached) => {
      const net = fetch(req).then((res) => { if (res.ok || res.type === "opaque") { const copy = res.clone(); caches.open(VERSION).then((c) => c.put(req, copy)); } return res; }).catch(() => cached);
      return cached || net;
    }));
  }
});
