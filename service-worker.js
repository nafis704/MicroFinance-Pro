const CACHE_NAME = 'microfinance-pro-v3';
const SAFE_STATIC_ASSETS = [
  './assets/css/style.css',
  './assets/js/indexeddb.js',
  './assets/js/offline-sync.js',
  './assets/js/app.js',
  './manifest.json'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => cache.addAll(SAFE_STATIC_ASSETS)).catch(() => {})
  );
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k)))
    )
  );
  self.clients.claim();
});

self.addEventListener('fetch', (event) => {
  if (event.request.method !== 'GET') return;

  const url = new URL(event.request.url);
  // Never cache any PHP page or API response
  if (url.pathname.endsWith('.php') || url.pathname.includes('/api/')) {
    return;
  }

  // Only cache safe static assets (CSS, JS, images, manifest)
  const isSafeStatic =
    url.pathname.includes('/assets/') ||
    url.pathname.endsWith('/manifest.json');

  if (!isSafeStatic) return;

  event.respondWith(
    fetch(event.request)
      .then((response) => {
        if (response && response.status === 200 && response.type === 'basic') {
          const clone = response.clone();
          caches.open(CACHE_NAME).then((cache) => cache.put(event.request, clone));
        }
        return response;
      })
      .catch(() => caches.match(event.request))
  );
});
