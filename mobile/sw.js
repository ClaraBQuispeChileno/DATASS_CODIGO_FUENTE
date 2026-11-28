const CACHE_NAME = 'sgmcr-mobile-v4';
const ASSETS = [
    './',
    './index.html',
    './app.css',
    './app.js',
    './manifest.webmanifest',
    './icon.svg'
];

self.addEventListener('install', event => {
    event.waitUntil(
        caches.open(CACHE_NAME).then(cache => cache.addAll(ASSETS))
    );
    self.skipWaiting();
});

self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys().then(keys => Promise.all(
            keys.filter(key => key.startsWith('sgmcr-mobile-') && key !== CACHE_NAME).map(key => caches.delete(key))
        ))
    );
    self.clients.claim();
});

self.addEventListener('fetch', event => {
    const url = new URL(event.request.url);
    if (event.request.method !== 'GET' || !ASSETS.some(asset => new URL(asset, self.registration.scope).href === url.href)) {
        return;
    }

    event.respondWith(
        caches.match(event.request).then(cached => (
            cached || fetch(event.request).then(response => {
                const copy = response.clone();
                caches.open(CACHE_NAME).then(cache => cache.put(event.request, copy));
                return response;
            })
        ))
    );
});
