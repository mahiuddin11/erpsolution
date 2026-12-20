// WTBL PWA service worker — static assets only, pages/data always fresh.
// [PWA 2026-11-29] Network-first: every asset is fetched fresh from the
// server, the cache is only an offline fallback. So a CSS/JS change on
// the server shows on the very first load — never a stale file.
// Pages (HTML), API calls and POST requests are never intercepted,
// so voucher/report data can never go stale.
const CACHE = 'wtbl-pwa-v1';
const STATIC_RE = /\.(?:css|js|png|jpg|jpeg|gif|webp|svg|ico|woff|woff2|ttf|eot)$/i;

self.addEventListener('install', (event) => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;
    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;
    if (!STATIC_RE.test(url.pathname)) return; // pages + data: network only

    event.respondWith(
        fetch(req)
            .then((res) => {
                if (res && res.ok) {
                    const copy = res.clone();
                    caches.open(CACHE).then((cache) => cache.put(req, copy));
                }
                return res;
            })
            .catch(() => caches.match(req)) // offline: serve cached asset
    );
});
