const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

const source = fs.readFileSync(
    path.resolve(__dirname, '..', '..', 'resources', 'js', 'pwa.js'),
    'utf8',
);
const workerSource = fs.readFileSync(
    path.resolve(__dirname, '..', '..', 'public', 'sw.js'),
    'utf8',
);

test('PWA registration runs once after the page loads', () => {
    let loadListener = null;
    let registeredPath = null;
    let caughtError = null;
    const navigator = {
        serviceWorker: {
            register(path) {
                registeredPath = path;
                return Promise.resolve();
            },
        },
    };
    const window = {
        addEventListener(name, listener) {
            assert.equal(name, 'load');
            loadListener = listener;
        },
    };
    vm.runInNewContext(source, { window, navigator, console: {
        error(error) {
            caughtError = error;
        },
    } });

    assert.equal(typeof loadListener, 'function');
    loadListener();
    assert.equal(registeredPath, '/sw.js');
    assert.equal(caughtError, null);
});

test('service worker caches the app shell and serves offline navigation and assets', async () => {
    const origin = 'https://cv.example.test';
    const listeners = new Map();
    const stores = new Map();
    let networkAvailable = false;
    const cache = {
        async addAll(paths) {
            for (const path of paths) {
                stores.get('cv-maker-shell-v1').set(
                    new URL(path, origin).href,
                    new Response(path, { status: 200 }),
                );
            }
        },
        async match(request) {
            const url = typeof request === 'string'
                ? new URL(request, origin).href
                : request.url;
            return stores.get('cv-maker-shell-v1').get(url);
        },
        async put(request, response) {
            stores.get('cv-maker-shell-v1').set(request.url, response);
        },
    };
    const caches = {
        async open(name) {
            if (!stores.has(name)) stores.set(name, new Map());
            return cache;
        },
        async keys() {
            return [...stores.keys()];
        },
        async delete(name) {
            return stores.delete(name);
        },
        async match(request) {
            const url = typeof request === 'string'
                ? new URL(request, origin).href
                : request.url;
            for (const entries of stores.values()) {
                if (entries.has(url)) return entries.get(url);
            }
            return undefined;
        },
    };
    const self = {
        location: { origin },
        clients: { claim: async () => {} },
        addEventListener(name, listener) {
            listeners.set(name, listener);
        },
        skipWaiting() {},
    };
    vm.runInNewContext(workerSource, {
        self,
        caches,
        URL,
        fetch: async (request) => {
            if (!networkAvailable) {
                throw new Error('Network unavailable');
            }

            return new Response(new URL(request.url).pathname, { status: 200 });
        },
    });

    let install;
    listeners.get('install')({ waitUntil(promise) { install = promise; } });
    await install;
    assert.deepEqual(await caches.keys(), ['cv-maker-shell-v1']);

    await caches.open('cv-maker-shell-v0');
    let activate;
    listeners.get('activate')({ waitUntil(promise) { activate = promise; } });
    await activate;
    assert.deepEqual(await caches.keys(), ['cv-maker-shell-v1']);

    let navigation;
    listeners.get('fetch')({
        request: { method: 'GET', mode: 'navigate', url: `${origin}/dashboard` },
        respondWith(promise) { navigation = promise; },
    });
    assert.equal(await (await navigation).text(), '/offline');

    networkAvailable = true;
    let privateNavigation;
    listeners.get('fetch')({
        request: { method: 'GET', mode: 'navigate', url: `${origin}/dashboard` },
        respondWith(promise) { privateNavigation = promise; },
    });
    assert.equal(await (await privateNavigation).text(), '/dashboard');

    networkAvailable = false;
    let homeNavigation;
    listeners.get('fetch')({
        request: { method: 'GET', mode: 'navigate', url: `${origin}/` },
        respondWith(promise) { homeNavigation = promise; },
    });
    assert.equal(await (await homeNavigation).text(), '/');

    let stylesheet;
    listeners.get('fetch')({
        request: { method: 'GET', mode: 'cors', url: `${origin}/assets/css/app.css` },
        respondWith(promise) { stylesheet = promise; },
    });
    assert.equal(await (await stylesheet).text(), '/assets/css/app.css');
});
