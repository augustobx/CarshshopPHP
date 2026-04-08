const CACHE_NAME = 'agencia-pwa-v2';
const STATIC_ASSETS = [
    'index.html',
    'assets/css/style.css',
    'assets/js/app.js'
];

self.addEventListener('install', event => {
    self.skipWaiting();
    event.waitUntil(
        caches.open(CACHE_NAME).then(cache => cache.addAll(STATIC_ASSETS))
    );
});

self.addEventListener('activate', event => {
    event.waitUntil(
        Promise.all([
            self.clients.claim(),
            caches.keys().then(names =>
                Promise.all(names.map(n => n !== CACHE_NAME ? caches.delete(n) : undefined))
            )
        ])
    );
});

self.addEventListener('fetch', event => {
    const url = new URL(event.request.url);

    // API requests → Network-first (nunca servir 401 cacheados)
    if (url.pathname.includes('/api/')) {
        event.respondWith(
            fetch(event.request)
                .catch(() => caches.match(event.request))
        );
        return;
    }

    // Static assets → Cache-first con actualización en background
    event.respondWith(
        caches.match(event.request).then(cached => {
            const fetched = fetch(event.request).then(response => {
                if (response && response.ok) {
                    const clone = response.clone();
                    caches.open(CACHE_NAME).then(cache => cache.put(event.request, clone));
                }
                return response;
            }).catch(() => cached);
            return cached || fetched;
        })
    );
});