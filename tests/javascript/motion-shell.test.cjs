const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

const source = fs.readFileSync(
    path.resolve(__dirname, '..', '..', 'resources', 'js', 'motion-shell.js'),
    'utf8',
);

function runMotionShell({ reduced = false } = {}) {
    const listeners = new Map();
    const root = {
        classList: {
            add() {},
            remove() {},
            contains: () => false,
        },
    };
    const title = { style: {} };
    const content = {
        style: {},
        querySelector: () => title,
    };
    const topbar = { style: {} };
    let currentTime = 0;
    const window = {
        addEventListener(name, callback) {
            listeners.set(`window:${name}`, callback);
        },
        matchMedia: () => ({ matches: reduced }),
        getComputedStyle: () => ({ getPropertyValue: () => '560ms' }),
        performance: { now: () => currentTime },
        sessionStorage: {
            getItem: () => null,
            setItem() {},
            removeItem() {},
        },
    };
    const document = {
        documentElement: root,
        querySelector(selector) {
            if (selector === '[data-view-topbar]') {
                return topbar;
            }
            if (selector === '[data-view-content]') {
                return content;
            }
            return null;
        },
        addEventListener(name, callback) {
            listeners.set(name, callback);
        },
    };
    vm.runInNewContext(source, { document, window });

    return {
        dispatch(name, event) {
            listeners.get(name)?.(event);
        },
        dispatchWindow(name, event) {
            listeners.get(`window:${name}`)?.(event);
        },
        setTime(value) {
            currentTime = value;
        },
    };
}

function createCsrfTab(initialToken, channels) {
    const listeners = new Map();
    const csrfMeta = {
        content: initialToken,
        dataset: {
            fieldName: 'csrf_test_name',
            headerName: 'X-CSRF-TOKEN',
            version: '1',
        },
    };
    const csrfInput = { name: 'csrf_test_name', value: initialToken };
    const document = {
        documentElement: {
            classList: {
                add() {},
                remove() {},
                contains: () => false,
            },
        },
        querySelector(selector) {
            return selector === 'meta[name="csrf-token"]' ? csrfMeta : null;
        },
        querySelectorAll(selector) {
            return selector === 'input[name]' ? [csrfInput] : [];
        },
        addEventListener(name, callback) {
            const callbacks = listeners.get(name) || [];
            callbacks.push(callback);
            listeners.set(name, callbacks);
        },
        dispatchEvent() {},
    };
    class MockBroadcastChannel {
        constructor(name) {
            this.name = name;
            this.listeners = new Map();
            channels.push(this);
        }

        addEventListener(name, callback) {
            this.listeners.set(name, callback);
        }

        postMessage(data) {
            for (const channel of channels) {
                if (channel === this || channel.name !== this.name) continue;
                channel.listeners.get('message')?.({ data });
            }
        }
    }
    const window = {
        BroadcastChannel: MockBroadcastChannel,
        addEventListener(name, callback) {
            const callbacks = listeners.get(`window:${name}`) || [];
            callbacks.push(callback);
            listeners.set(`window:${name}`, callbacks);
        },
        matchMedia: () => ({ matches: false }),
        getComputedStyle: () => ({ getPropertyValue: () => '560ms' }),
        performance: { now: () => 0 },
        sessionStorage: {
            getItem: () => null,
            setItem() {},
            removeItem() {},
        },
    };
    class MockCustomEvent {
        constructor(name, options) {
            this.type = name;
            this.detail = options?.detail;
        }
    }
    vm.runInNewContext(source, { document, window, CustomEvent: MockCustomEvent });

    return {
        csrfInput,
        csrfMeta,
        broadcast(data) {
            channels.at(-1).postMessage(data);
        },
        dispatch(name, event) {
            for (const callback of listeners.get(name) || []) {
                callback(event);
            }
        },
        dispatchWindow(name, event = {}) {
            for (const callback of listeners.get(`window:${name}`) || []) {
                callback(event);
            }
        },
    };
}

function transitionEvent() {
    return {
        prevented: false,
        preventDefault() {
            this.prevented = true;
        },
    };
}

test('HTMX transitions fall back when swaps overlap or reduced motion is enabled', () => {
    const shell = runMotionShell();
    const first = transitionEvent();
    shell.dispatch('htmx:beforeTransition', first);
    assert.equal(first.prevented, false);

    const overlapping = transitionEvent();
    shell.setTime(300);
    shell.dispatch('htmx:beforeTransition', overlapping);
    assert.equal(overlapping.prevented, true);

    const settled = transitionEvent();
    shell.setTime(660);
    shell.dispatch('htmx:beforeTransition', settled);
    assert.equal(settled.prevented, false);

    const reducedShell = runMotionShell({ reduced: true });
    const reducedTransition = transitionEvent();
    reducedShell.dispatch('htmx:beforeTransition', reducedTransition);
    assert.equal(reducedTransition.prevented, true);
});

test('CSRF token updates are shared with other tabs and refresh their form fields', () => {
    const channels = [];
    const firstTab = createCsrfTab('token-old', channels);
    const secondTab = createCsrfTab('token-old', channels);

    firstTab.dispatchWindow('pageshow', { persisted: false });
    firstTab.dispatch('htmx:afterRequest', {
        detail: {
            failed: false,
            xhr: {
                status: 200,
                getResponseHeader: (name) => {
                    if (name === 'X-CSRF-TOKEN') return 'token-new';
                    if (name === 'X-CSRF-TOKEN-VERSION') return '2';
                    return null;
                },
            },
        },
    });

    assert.equal(firstTab.csrfMeta.content, 'token-new');
    assert.equal(secondTab.csrfMeta.content, 'token-new');
    assert.equal(secondTab.csrfMeta.dataset.version, '2');
    assert.equal(secondTab.csrfInput.value, 'token-new');
    firstTab.broadcast({ type: 'csrf-token', token: 'token-old', version: 1 });
    assert.equal(secondTab.csrfMeta.content, 'token-new');
    secondTab.csrfMeta.content = 'token-old';
    secondTab.csrfMeta.dataset.version = '1';
    secondTab.csrfInput.value = 'token-old';
    secondTab.dispatchWindow('pageshow', { persisted: false });
    assert.equal(secondTab.csrfMeta.content, 'token-new');

    const request = { detail: { verb: 'post', headers: {} } };
    secondTab.dispatch('htmx:configRequest', request);
    assert.equal(request.detail.headers['X-CSRF-TOKEN'], 'token-new');
});

test('a BFCache-restored tab requests the current token instead of publishing stale state', () => {
    const channels = [];
    const currentTab = createCsrfTab('token-current', channels);
    const restoredTab = createCsrfTab('token-old', channels);

    currentTab.dispatchWindow('pageshow', { persisted: false });
    restoredTab.csrfMeta.content = 'token-old';
    restoredTab.csrfMeta.dataset.version = '0';
    restoredTab.csrfInput.value = 'token-old';
    restoredTab.dispatchWindow('pageshow', { persisted: true });

    assert.equal(currentTab.csrfMeta.content, 'token-current');
    assert.equal(restoredTab.csrfMeta.content, 'token-current');
    assert.equal(restoredTab.csrfMeta.dataset.version, '1');
    assert.equal(restoredTab.csrfInput.value, 'token-current');
});
