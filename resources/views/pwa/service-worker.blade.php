{{-- Served as JavaScript at /sw.js (see App\Support\ServiceWorker). --}}
// What is kept on the device is the app's own look and nothing else: pages, photos and answers
// hold children's records, and a phone is shared, lost or sold.
const CACHE = 'nursery-{{ $version }}';
const OFFLINE = '/offline.html';
const KEPT_AHEAD = [OFFLINE, '/images/brand/app-192.png'];
const KEPT_ONCE_SEEN = ['/build/assets/', '/assets/zad/', '/images/brand/'];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE)
        .then((cache) => cache.addAll(KEPT_AHEAD.map((url) => new Request(url, { cache: 'reload' }))))
        .then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(caches.keys()
        .then((names) => Promise.all(names.filter((name) => name !== CACHE).map((name) => caches.delete(name))))
        .then(() => self.clients.claim()));
});

const fromDeviceFirst = async (request) => {
    const cache = await caches.open(CACHE);
    const kept = await cache.match(request);

    if (kept) return kept;

    const response = await fetch(request);

    if (response.ok && response.type === 'basic') cache.put(request, response.clone());

    return response;
};

self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);

    if (url.origin !== self.location.origin) return;

    // Pages always come from the server; without a connection the offline page explains itself.
    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.match(OFFLINE)));

        return;
    }

    if (request.method === 'GET' && KEPT_ONCE_SEEN.some((path) => url.pathname.startsWith(path))) {
        event.respondWith(fromDeviceFirst(request));
    }
});
