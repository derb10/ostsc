const CACHE_NAME = 'osclibrary-v2';
const STATIC_ASSETS = [
    '/',
    '/index.php',
    '/opac.php',
    '/digital-collections.php',
    '/events.php',
    '/rooms.php',
    '/my-account.php',
    '/my-reading.php',
    '/browse.php',
    '/assets/css/style.css',
    '/assets/css/enhancements.css',
    '/assets/images/logo.jpg',
    '/manifest.json',
    '/api/v2.php/books?limit=20',
    '/api/v2.php/categories'
];

const EXTERNAL_ASSETS = [
    'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Lora:wght@400;500;600;700&display=swap',
    'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css'
];

const API_CACHE_NAME = 'ostsc-api-v1';
const API_ENDPOINTS = [
    '/api/v2.php/books',
    '/api/v2.php/categories',
    '/api/v2.php/popular',
    '/api/v2.php/stats'
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => {
                console.log('Caching static assets');
                return cache.addAll(STATIC_ASSETS);
            })
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((cacheNames) => {
            return Promise.all(
                cacheNames.map((cacheName) => {
                    if (cacheName !== CACHE_NAME) {
                        console.log('Clearing old cache:', cacheName);
                        return caches.delete(cacheName);
                    }
                })
            );
        }).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);

    if (request.method !== 'GET') return;

    // Handle API requests with special caching
    if (url.pathname.startsWith('/api/v2.php')) {
        event.respondWith(handleApiRequest(request));
        return;
    }

    if (url.origin === location.origin) {
        event.respondWith(
            caches.match(request)
                .then((cachedResponse) => {
                    if (cachedResponse) {
                        fetch(request)
                            .then((networkResponse) => {
                                if (networkResponse && networkResponse.status === 200) {
                                    caches.open(CACHE_NAME)
                                        .then((cache) => cache.put(request, networkResponse.clone()));
                                }
                            })
                            .catch(() => {});
                        return cachedResponse;
                    }

                    return fetch(request)
                        .then((networkResponse) => {
                            if (networkResponse && networkResponse.status === 200) {
                                const responseClone = networkResponse.clone();
                                caches.open(CACHE_NAME)
                                    .then((cache) => cache.put(request, responseClone));
                            }
                            return networkResponse;
                        })
                        .catch(() => {
                            if (request.destination === 'document') {
                                return caches.match('/index.php');
                            }
                        });
                })
        );
    } else {
        event.respondWith(
            caches.match(request)
                .then((cachedResponse) => {
                    return cachedResponse || fetch(request)
                        .then((networkResponse) => {
                            if (networkResponse && networkResponse.status === 200) {
                                const responseClone = networkResponse.clone();
                                caches.open(CACHE_NAME)
                                    .then((cache) => cache.put(request, responseClone));
                            }
                            return networkResponse;
                        });
                })
        );
    }
});

// API Request Handler with Caching
async function handleApiRequest(request) {
    const cache = await caches.open(API_CACHE_NAME);
    const cachedResponse = await cache.match(request);
    
    // Return cached if exists and less than 5 minutes old
    if (cachedResponse) {
        const cachedTime = cachedResponse.headers.get('sw-cached-time');
        if (cachedTime && Date.now() - parseInt(cachedTime) < 300000) {
            return cachedResponse;
        }
    }
    
    try {
        const networkResponse = await fetch(request);
        if (networkResponse && networkResponse.status === 200) {
            // Clone and add cache timestamp
            const responseToCache = networkResponse.clone();
            const headers = new Headers(responseToCache.headers);
            headers.append('sw-cached-time', Date.now().toString());
            
            const cachedResponseWithTime = new Response(await responseToCache.blob(), {
                status: responseToCache.status,
                statusText: responseToCache.statusText,
                headers: headers
            });
            
            await cache.put(request, cachedResponseWithTime);
        }
        return networkResponse;
    } catch (error) {
        // Return cached response if network fails
        if (cachedResponse) {
            return cachedResponse;
        }
        return new Response(JSON.stringify({ error: 'Offline', cached: false }), {
            status: 503,
            headers: { 'Content-Type': 'application/json' }
        });
    }
}

self.addEventListener('sync', (event) => {
    if (event.tag === 'sync-data') {
        event.waitUntil(syncData());
    }
});

async function syncData() {
    console.log('Background sync triggered');
}

self.addEventListener('push', (event) => {
    const options = {
        body: event.data ? event.data.text() : 'New update from Oromia Science Cafe Library',
        icon: '/assets/images/logo.jpg',
        badge: '/assets/images/logo.jpg',
        vibrate: [100, 50, 100],
        data: {
            dateOfArrival: Date.now(),
            primaryKey: 1
        },
        actions: [
            { action: 'explore', title: 'Explore Library' },
            { action: 'close', title: 'Close' }
        ]
    };

    event.waitUntil(
        self.registration.showNotification('Oromia Science Cafe Library', options)
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    if (event.action === 'explore') {
        event.waitUntil(
            clients.openWindow('/opac.php')
        );
    }
});
