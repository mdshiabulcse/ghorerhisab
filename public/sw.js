/* Minimal shell cache — keeps assets available when offline. */
const CACHE = 'gh-shell-v2';
const SHELL = [
    '/',
    '/offline.html',
    '/manifest.webmanifest',
    '/favicon.svg',
    '/icons/icon-192.png',
    '/icons/icon-512.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE).then((cache) => cache.addAll(SHELL)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k)))).then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;

    // Network-first for app navigations; cache-first for static assets.
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request)
                .then((res) => {
                    const copy = res.clone();
                    caches.open(CACHE).then((cache) => cache.put(request, copy));
                    return res;
                })
                .catch(async () => (await caches.match(request)) || (await caches.match('/offline.html'))),
        );
        return;
    }

    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/icons/') || url.pathname.startsWith('/fonts/')) {
        event.respondWith(
            caches.match(request).then((cached) => {
                const fetched = fetch(request)
                    .then((res) => {
                        const copy = res.clone();
                        caches.open(CACHE).then((cache) => cache.put(request, copy));
                        return res;
                    })
                    .catch(() => cached);
                return cached || fetched;
            }),
        );
    }
});
