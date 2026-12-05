/* DeClass PWA service worker.
 *
 * Estrategia:
 *  - navegacao (HTML): network-first, caindo para cache e por fim
 *    para a pagina offline quando sem conexao;
 *  - assets estaticos (css/js/img/fontes): cache-first com
 *    atualizacao em segundo plano (stale-while-revalidate);
 *  - chamadas de API/formularios (POST etc): sempre rede — nunca
 *    sao interceptadas para nao corromper dados.
 */
const VERSION = 'declass-pwa-v2';
const CACHE_SHELL = VERSION + '-shell';
const CACHE_PAGES = VERSION + '-pages';
const CACHE_ASSETS = VERSION + '-assets';

// O manifest nao entra no precache: e dinamico por dominio (marca do
// tenant) e o navegador o busca pelo proprio fluxo de instalacao.
const PRECACHE = [
    '/offline.html',
    '/pwa/icon-192.png',
    '/pwa/icon-512.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_SHELL)
            .then((cache) => cache.addAll(PRECACHE))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys.filter((key) => key.indexOf(VERSION) !== 0)
                    .map((key) => caches.delete(key))
            ))
            .then(() => self.clients.claim())
    );
});

function ehAssetEstatico(url) {
    return /\.(css|js|png|jpe?g|gif|svg|webp|woff2?|ttf|eot|ico)(\?.*)?$/.test(url.pathname)
        || url.pathname.startsWith('/vendor/')
        || url.pathname.startsWith('/build/')
        || url.pathname.startsWith('/pwa/');
}

self.addEventListener('fetch', (event) => {
    const request = event.request;

    // So GET e mesmo origin — POST/PUT/etc seguem direto para a rede.
    if (request.method !== 'GET') {
        return;
    }
    const url = new URL(request.url);
    if (url.origin !== self.location.origin) {
        return;
    }

    // Assets estaticos: cache-first com revalidacao em background.
    if (ehAssetEstatico(url)) {
        event.respondWith(
            caches.open(CACHE_ASSETS).then(async (cache) => {
                const cached = await cache.match(request);
                const atualizacao = fetch(request).then((response) => {
                    if (response && response.ok) {
                        cache.put(request, response.clone());
                    }
                    return response;
                }).catch(() => null);
                return cached || (await atualizacao) || cached;
            })
        );
        return;
    }

    // Navegacao: network-first com fallback offline.
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request)
                .then((response) => {
                    if (response && response.ok) {
                        const clone = response.clone();
                        caches.open(CACHE_PAGES).then((cache) => cache.put(request, clone));
                    }
                    return response;
                })
                .catch(async () => {
                    const cached = await caches.match(request);
                    return cached || caches.match('/offline.html');
                })
        );
    }
});
