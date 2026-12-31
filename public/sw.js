/**
 * Service Worker — SIMPEG Perumda Air Minum Tirta Perwira
 *
 * Aman untuk Laravel + Livewire 3:
 *  - Non-GET, cross-origin, /livewire/*, /api/*, /iclock/*: Network Only
 *  - Auth & rute PII (dokumen, foto pegawai, storage, backup): Network Only
 *  - Navigasi HTML: Network First (tanpa menyimpan HTML ke cache) -> /offline.html
 *  - Aset hashed Vite & ikon statis: Cache First (runtime versioned cache)
 */

const SHELL_CACHE = 'simpeg-tp-shell-v2';
const ASSET_CACHE = 'simpeg-tp-assets-v2';
const OFFLINE_URL = '/offline.html';

const PRECACHE_URLS = [
  '/offline.html',
  '/manifest.json',
  '/images/icons/icon-192x192.png',
  '/images/icons/icon-512x512.png',
  '/assets/images/logo-pdam.png',
  '/assets/images/logo-pdam.webp',
];

const NETWORK_ONLY_PREFIXES = [
  '/livewire/',
  '/api/',
  '/iclock/',
  '/image-view/',
  '/storage/',
];

const AUTH_PATHS = [
  '/login',
  '/panel/login',
  '/panel/logout',
  '/mobile/login',
  '/admin/login',
  '/employee/login',
  '/user/login',
];

const SENSITIVE_PATTERNS = [
  /^\/panel\/[^/]+\/dokumen\/.*\/unduh/,
  /^\/panel\/[^/]+\/pegawai\/.*\/foto/,
  /^\/panel\/[^/]+\/backup/,
];

function isNetworkOnlyPath(pathname) {
  if (NETWORK_ONLY_PREFIXES.some((prefix) => pathname.startsWith(prefix))) {
    return true;
  }

  if (AUTH_PATHS.some((path) => pathname === path || pathname.startsWith(`${path}/`))) {
    return true;
  }

  return SENSITIVE_PATTERNS.some((pattern) => pattern.test(pathname));
}

function isCacheableStaticAsset(pathname) {
  return (
    pathname.startsWith('/build/assets/') ||
    pathname.startsWith('/vendor/livewire/') ||
    pathname.startsWith('/images/icons/') ||
    pathname.startsWith('/assets/images/') ||
    pathname === '/manifest.json'
  );
}

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(SHELL_CACHE)
      .then((cache) => cache.addAll(PRECACHE_URLS.map((url) => new Request(url, { cache: 'reload' }))))
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((cacheNames) =>
        Promise.all(
          cacheNames
            .filter((name) => name !== SHELL_CACHE && name !== ASSET_CACHE)
            .map((name) => caches.delete(name))
        )
      )
      .then(() => self.clients.claim())
  );
});

self.addEventListener('message', (event) => {
  const type = event.data?.type;

  if (type === 'SKIP_WAITING') {
    self.skipWaiting();
    return;
  }

  if (type === 'CLEAR_RUNTIME_CACHE') {
    event.waitUntil(
      caches.keys().then((cacheNames) =>
        Promise.all(
          cacheNames
            .filter((name) => name !== SHELL_CACHE)
            .map((name) => caches.delete(name))
        )
      )
    );
  }
});

self.addEventListener('fetch', (event) => {
  const { request } = event;

  if (request.method !== 'GET') {
    return;
  }

  const url = new URL(request.url);

  if (url.origin !== self.location.origin || !url.protocol.startsWith('http')) {
    return;
  }

  if (isNetworkOnlyPath(url.pathname)) {
    return;
  }

  // Navigasi HTML selalu Network First tanpa menyimpan HTML ke cache.
  if (request.mode === 'navigate') {
    event.respondWith(
      fetch(request).catch(() => caches.match(OFFLINE_URL))
    );
    return;
  }

  // Cache First hanya untuk aset Vite ber-hash dan ikon statis.
  if (isCacheableStaticAsset(url.pathname)) {
    event.respondWith(
      caches.match(request).then((cached) => {
        if (cached) {
          return cached;
        }

        return fetch(request).then((response) => {
          if (response && response.ok && response.type === 'basic') {
            const copy = response.clone();
            caches.open(ASSET_CACHE).then((cache) => cache.put(request, copy));
          }

          return response;
        });
      })
    );
  }
});

self.addEventListener('push', (event) => {
  let data = {};
  try {
    data = event.data ? event.data.json() : {};
  } catch {
    data = {};
  }

  const options = {
    body: data.body || 'Ada notifikasi baru dari SIMPEG PDAM Purbalingga.',
    icon: '/images/icons/icon-192x192.png',
    badge: '/images/icons/icon-72x72.png',
    vibrate: [150, 80, 150],
    data: { url: data.url || '/panel' },
  };

  event.waitUntil(
    self.registration.showNotification(data.title || 'SIMPEG PDAM Purbalingga', options)
  );
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  const targetUrl = event.notification.data?.url || '/panel';

  event.waitUntil(
    self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
      for (const client of clientList) {
        if (client.url.startsWith(self.location.origin) && 'focus' in client) {
          client.navigate(targetUrl);
          return client.focus();
        }
      }

      if (self.clients.openWindow) {
        return self.clients.openWindow(targetUrl);
      }

      return undefined;
    })
  );
});
