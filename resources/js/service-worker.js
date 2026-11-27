const CACHE_NAME = 'uncp-room-v1';
const STATIC_ASSETS = [
    '/',
    '/manifest.json',
    '/js/app.js',
    '/css/app.css',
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
        // Network-first for pages
        event.respondWith(
            fetch(request)
                .catch(() => caches.match('/offline'))
        );
    } else {
        // Cache-first for static assets
        event.respondWith(
            caches.match(request)
                .then((cachedResponse) => cachedResponse || fetch(request))
        );
    }
});
