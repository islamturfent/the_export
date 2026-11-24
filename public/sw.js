/**
 * THE EXPORT - PWA Service Worker
 * Offline Caching & Background Sync Strategy
 */

const CACHE_NAME = 'the-export-v1';
const PRECACHE_ASSETS = [
    './assets/css/app.css',
    './assets/js/app.js',
    './assets/icons/icon-192.svg',
    './assets/icons/icon-512.svg',
    './manifest.json'
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return cache.addAll(PRECACHE_ASSETS).catch((err) => {
                console.warn('PWA precache notice:', err);
            });
        }).then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((cacheNames) => {
            return Promise.all(
                cacheNames.map((cache) => {
                    if (cache !== CACHE_NAME) {
                        return caches.delete(cache);
                    }
                })
            );
        }).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    // Only intercept GET requests
    if (event.request.method !== 'GET') {
        return;
    }

    const requestUrl = new URL(event.request.url);

    // Bypass API calls from service worker cache to ensure live trade data
    if (requestUrl.pathname.includes('/api/')) {
        return;
    }

    event.respondWith(
        fetch(event.request)
            .then((networkResponse) => {
                // If valid response for static asset, update cache
                if (networkResponse && networkResponse.status === 200 && networkResponse.type === 'basic') {
                    if (requestUrl.pathname.match(/\.(css|js|svg|png|jpg|ico|woff2)$/)) {
                        const responseToCache = networkResponse.clone();
                        caches.open(CACHE_NAME).then((cache) => {
                            cache.put(event.request, responseToCache);
                        });
                    }
                }
                return networkResponse;
            })
            .catch(() => {
                // Network failed, try cache
                return caches.match(event.request).then((cachedResponse) => {
                    if (cachedResponse) {
                        return cachedResponse;
                    }
                    // Offline fallback notice if navigating HTML
                    if (event.request.headers.get('accept') && event.request.headers.get('accept').includes('text/html')) {
                        return new Response(
                            '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>Offline | THE EXPORT</title><style>body{font-family:sans-serif;background:#0c2340;color:#fff;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;text-align:center;padding:1.5rem}.card{background:#ffffff;color:#0c2340;border-radius:12px;padding:2.5rem;max-width:480px;box-shadow:0 8px 30px rgba(0,0,0,0.3)}h1{color:#f68b1f;margin-top:0}button{background:#0c2340;color:#fff;border:none;padding:10px 20px;border-radius:6px;font-weight:700;cursor:pointer}</style></head><body><div class="card"><h1>⚡ Offline Notice</h1><p>You are currently offline. Your active trade session will synchronize automatically once your connection is restored.</p><button onclick="window.location.reload()">Retry Connection</button></div></body></html>',
                            { headers: { 'Content-Type': 'text/html; charset=utf-8' } }
                        );
                    }
                });
            })
    );
});
