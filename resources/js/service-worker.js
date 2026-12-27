const CACHE_NAME = 'uncp-room-v2';
const OFFLINE_URL = '/offline';
// Hanya aset yang benar-benar tersedia di public/ (diverifikasi test).
// Vite hashed assets (/build/assets/*) tidak stabil namanya, jadi tidak
// di-precache; akan masuk cache runtime saat dimuat pertama kali.
const STATIC_ASSETS = [
    OFFLINE_URL,
    '/manifest.json',
    '/images/icons/icon-72x72.png',
    '/images/icons/icon-96x96.png',
    '/images/icons/icon-128x128.png',
    '/images/icons/icon-144x144.png',
    '/images/icons/icon-152x152.png',
    '/images/icons/icon-192x192.png',
    '/images/icons/icon-384x384.png',
    '/images/icons/icon-512x512.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => cache.addAll(STATIC_ASSETS))
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((cacheNames) =>
            Promise.all(
                cacheNames
                    .filter((name) => name !== CACHE_NAME)
                    .map((name) => caches.delete(name))
            )
        )
    );
    self.clients.claim();
});

// Network-first strategy for HTML pages, cache-first for static assets
self.addEventListener('fetch', (event) => {
    const { request } = event;

    // Never serve sensitive authenticated routes from cache
    if (request.url.includes('/dashboard') ||
        request.url.includes('/reservations') ||
        request.url.includes('/notifications') ||
        request.url.includes('/api/') ||
        request.method === 'POST') {
        event.respondWith(fetch(request));
        return;
    }

    if (request.destination === 'document') {
        // Network-first for pages, offline fallback dari cache
        event.respondWith(
            fetch(request).catch(async () => {
                const cached = await caches.match(OFFLINE_URL);
                return cached || new Response('Anda sedang offline.', {
                    status: 503,
                    headers: { 'Content-Type': 'text/plain; charset=utf-8' },
                });
            })
        );
    } else {
        // Cache-first for static assets, simpan salinan runtime yang valid
        event.respondWith(
            caches.match(request).then((cachedResponse) => {
                if (cachedResponse) {
                    return cachedResponse;
                }

                return fetch(request).then((response) => {
                    if (response && response.ok && request.method === 'GET') {
                        const copy = response.clone();
                        caches.open(CACHE_NAME).then((cache) => cache.put(request, copy));
                    }
                    return response;
                });
            })
        );
    }
});
