const CACHE_NAME = 'pokechallenge-ghpages-v14';
const STATIC_FILES = [
    './',
    './index.html',
    './manifest.json',
    './assets/css/style.css?v=80',
    './assets/js/app.js?v=6',
    './assets/img/arena-bg.jpg?v=4',
    './assets/img/icon-192.png',
    './assets/img/icon-512.png',
    './assets/img/icon.svg',
    './assets/img/attacks/fire_blast.gif',
    './assets/img/attacks/water_pulse.gif',
    './assets/img/attacks/grass_storm.gif',
    './assets/img/attacks/bug_beam.gif',
    './assets/img/attacks/physical_slash.gif',
    './assets/img/attacks/special_beam.gif'
];

self.addEventListener('install', (e) => {
    e.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => cache.addAll(STATIC_FILES).catch(() => {}))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (e) => {
    e.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (e) => {
    if (e.request.method !== 'GET') return;
    e.respondWith(
        fetch(e.request)
            .then((res) => {
                if (res && res.status === 200 && res.type === 'basic') {
                    const copy = res.clone();
                    caches.open(CACHE_NAME).then((c) => c.put(e.request, copy));
                }
                return res;
            })
            .catch(() => caches.match(e.request).then((m) => m || caches.match('./index.html')))
    );
});
