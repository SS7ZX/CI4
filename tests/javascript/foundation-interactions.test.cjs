const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

const themeSource = fs.readFileSync(
    path.resolve(__dirname, '..', '..', 'resources', 'js', 'theme.js'),
    'utf8',
);
const foundationSource = fs.readFileSync(
    path.resolve(__dirname, '..', '..', 'resources', 'js', 'foundation.js'),
    'utf8',
);

class MockElement {
    constructor(textContent = '') {
        this.id = '';
        this.textContent = textContent;
        this.dataset = {};
        this.attributes = new Map();
        this.listeners = new Map();
        this.hidden = false;
        this.value = '';
        this.focused = false;
        this.clickCount = 0;
    }

    addEventListener(name, listener) {
        const listeners = this.listeners.get(name) || [];
        listeners.push(listener);
        this.listeners.set(name, listeners);
    }

    dispatch(name, event = {}) {
        event.target ??= this;
        event.preventDefault ??= () => {
            event.defaultPrevented = true;
        };
        for (const listener of this.listeners.get(name) || []) {
            listener(event);
        }
        return event;
    }

    setAttribute(name, value) {
        this.attributes.set(name, value);
    }

    getAttribute(name) {
        return this.attributes.get(name) ?? null;
    }

    removeAttribute(name) {
        this.attributes.delete(name);
    }

    hasAttribute(name) {
        return this.attributes.has(name);
    }

    click() {
        this.clickCount += 1;
        this.dispatch('click');
    }

    focus() {
        this.focused = true;
    }

    scrollIntoView() {
        this.scrolledIntoView = true;
    }
}

class MockInput extends MockElement {}

function createTheme({
    storedTheme = null,
    reducedMotion = false,
    viewTransitionAvailable = false,
    viewTransitionThrows = false,
    storageAvailable = true,
} = {}) {
    const rootClasses = new Set();
    const root = {
        dataset: {},
        style: {},
        classList: {
            add: (value) => rootClasses.add(value),
            contains: (value) => rootClasses.has(value),
            remove: (value) => rootClasses.delete(value),
        },
    };
    const buttons = [];
    const documentListeners = new Map();
    const writes = [];
    const transitions = [];
    const mediaQueries = [];
    const motionPreference = { matches: reducedMotion };
    const themeColor = new MockElement();
    themeColor.dataset.lightColor = '#f4f0e8';
    themeColor.dataset.darkColor = '#0e0e10';
    const document = {
        documentElement: root,
        readyState: 'loading',
        querySelector: (selector) => selector === 'meta[name="theme-color"]' ? themeColor : null,
        querySelectorAll: (selector) => selector === '[data-theme-toggle]' ? buttons : [],
        addEventListener: (name, listener) => documentListeners.set(name, listener),
    };
    const window = {
        matchMedia: (query) => {
            mediaQueries.push(query);
            if (query === '(prefers-reduced-motion: reduce)') {
                return motionPreference;
            }
            assert.fail(`Unexpected media query: ${query}`);
        },
    };
    if (viewTransitionAvailable) {
        document.startViewTransition = (update) => {
            if (viewTransitionThrows) {
                throw new Error('View Transition API failed');
            }
            update();
            let finish;
            const finished = new Promise((resolve) => {
                finish = resolve;
            });
            transitions.push({ finish, finished });
            return { finished };
        };
    }
    const localStorage = {
        getItem: (key) => {
            if (!storageAvailable) {
                throw new Error('Storage is unavailable');
            }
            assert.equal(key, 'cv-maker-theme');
            return storedTheme;
        },
        setItem: (key, value) => {
            if (!storageAvailable) {
                throw new Error('Storage is unavailable');
            }
            storedTheme = value;
            writes.push([key, value]);
        },
    };

    vm.runInNewContext(themeSource, { document, localStorage, window });

    return {
        addToggleButton() {
            const button = new MockElement();
            button.dataset.labelLight = 'Aktifkan tema terang';
            button.dataset.labelDark = 'Aktifkan tema gelap';
            buttons.push(button);
            return button;
        },
        dispatchReady() {
            documentListeners.get('DOMContentLoaded')();
        },
        finishTransition(index = 0) {
            transitions[index].finish();
        },
        get root() {
            return root;
        },
        get transitions() {
            return transitions;
        },
        get writes() {
            return writes;
        },
        get mediaQueries() {
            return mediaQueries;
        },
        get themeColor() {
            return themeColor;
        },
        window,
    };
}

function createPalette() {
    const input = new MockInput();
    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-expanded', 'false');
    const empty = new MockElement();
    empty.setAttribute('role', 'status');
    empty.setAttribute('aria-live', 'polite');
    const results = [
        new MockElement('Buka dashboard'),
        new MockElement('Dashboard CV'),
        new MockElement('Lihat tema CV'),
    ];
    results.forEach((result, index) => {
        result.id = `command-result-${index + 1}`;
        result.setAttribute('role', 'option');
        result.setAttribute('aria-selected', 'false');
    });
    const openButton = new MockElement();
    const themeButton = new MockElement();
    themeButton.dataset.themeToggle = '';
    const palette = new MockElement();
    palette.querySelector = (selector) => {
        if (selector === '[data-command-input]') return input;
        if (selector === '[data-command-empty]') return empty;
        return null;
    };
    palette.querySelectorAll = (selector) => (
        selector === '[data-command-result]' ? results : []
    );
    const documentListeners = new Map();
    const document = {
        querySelector: (selector) => (
            selector === '[data-command-palette]' ? palette : null
        ),
        querySelectorAll: (selector) => {
            if (selector === '[data-command-open]') return [openButton];
            if (selector === '[data-theme-toggle]') return [themeButton];
            return [];
        },
        addEventListener: (name, listener) => documentListeners.set(name, listener),
        getElementById: () => null,
    };
    const window = { cvTheme: { toggleCount: 0, toggle() { this.toggleCount += 1; } } };
    const context = {
        document,
        window,
        HTMLInputElement: MockInput,
        HTMLTextAreaElement: class MockTextArea {},
        requestAnimationFrame: (callback) => callback(),
    };

    vm.runInNewContext(foundationSource, context);

    return {
        documentListeners,
        empty,
        input,
        openButton,
        palette,
        results,
        themeButton,
        window,
    };
}

test('stored dark preference is restored and toggle updates accessible state', () => {
    const theme = createTheme({ storedTheme: 'dark' });
    const button = theme.addToggleButton();
    theme.dispatchReady();

    assert.equal(theme.window.cvTheme.get(), 'dark');
    assert.equal(theme.root.dataset.theme, 'dark');
    assert.equal(theme.themeColor.getAttribute('content'), '#0e0e10');
    assert.equal(button.getAttribute('aria-pressed'), 'true');
    assert.equal(button.getAttribute('aria-label'), 'Aktifkan tema terang');

    theme.window.cvTheme.toggle();

    assert.equal(theme.window.cvTheme.get(), 'light');
    assert.equal(theme.root.dataset.theme, 'light');
    assert.equal(theme.themeColor.getAttribute('content'), '#f4f0e8');
    assert.equal(button.getAttribute('aria-pressed'), 'false');
    assert.equal(button.getAttribute('aria-label'), 'Aktifkan tema gelap');
    assert.deepEqual(theme.writes, [['cv-maker-theme', 'light']]);
});

test('light is the default without a stored preference or system-theme lookup', () => {
    const lightTheme = createTheme();
    assert.equal(lightTheme.window.cvTheme.get(), 'light');
    assert.deepEqual(lightTheme.mediaQueries, ['(prefers-reduced-motion: reduce)']);
    assert.deepEqual(lightTheme.writes, []);
});

test('animates explicit theme changes only when view transitions are available', async () => {
    const theme = createTheme({ viewTransitionAvailable: true });
    const button = theme.addToggleButton();
    theme.dispatchReady();

    assert.equal(theme.transitions.length, 0);
    theme.window.cvTheme.toggle();
    assert.equal(theme.transitions.length, 1);
    assert.equal(theme.root.dataset.theme, 'dark');
    assert.equal(theme.root.classList.contains('theme-transitioning'), true);
    assert.equal(button.getAttribute('aria-pressed'), 'true');

    theme.finishTransition();
    await Promise.resolve();
    assert.equal(theme.root.classList.contains('theme-transitioning'), false);
});

test('skips theme transitions when reduced motion is enabled', () => {
    const theme = createTheme({ reducedMotion: true, viewTransitionAvailable: true });

    theme.window.cvTheme.set('dark');

    assert.equal(theme.window.cvTheme.get(), 'dark');
    assert.equal(theme.transitions.length, 0);
    assert.equal(theme.root.classList.contains('theme-transitioning'), false);
});

test('falls back to an immediate theme change if the transition API throws', () => {
    const theme = createTheme({ viewTransitionAvailable: true, viewTransitionThrows: true });

    theme.window.cvTheme.set('dark');

    assert.equal(theme.window.cvTheme.get(), 'dark');
    assert.equal(theme.root.classList.contains('theme-transitioning'), false);
});

test('keeps the selected theme for the current page when storage is unavailable', () => {
    const theme = createTheme({ storageAvailable: false });

    theme.window.cvTheme.set('dark');

    assert.equal(theme.window.cvTheme.get(), 'dark');
    assert.deepEqual(theme.writes, []);
});

test('command shortcut filters results, moves selection, and works without dialog methods', () => {
    const ui = createPalette();
    const shortcut = ui.documentListeners.get('keydown');
    const shortcutEvent = {
        key: 'k',
        ctrlKey: true,
        metaKey: false,
        target: new MockElement(),
        preventDefault() {
            this.defaultPrevented = true;
        },
    };
    shortcut(shortcutEvent);

    assert.equal(shortcutEvent.defaultPrevented, true);
    assert.equal(ui.palette.hasAttribute('open'), true);
    assert.equal(ui.input.focused, true);
    assert.equal(ui.input.getAttribute('aria-expanded'), 'true');

    ui.input.value = 'dashboard';
    ui.input.dispatch('input');
    assert.deepEqual(ui.results.map((item) => item.hidden), [false, false, true]);
    assert.equal(ui.results[0].getAttribute('aria-selected'), 'true');
    assert.equal(ui.input.getAttribute('aria-activedescendant'), ui.results[0].id);
    assert.equal(ui.empty.hidden, true);

    ui.input.dispatch('keydown', {
        key: 'ArrowDown',
        preventDefault() {
            this.defaultPrevented = true;
        },
    });
    assert.equal(ui.results[1].getAttribute('aria-selected'), 'true');
    assert.equal(ui.results[0].getAttribute('aria-selected'), 'false');
    assert.equal(ui.input.getAttribute('aria-activedescendant'), ui.results[1].id);
    assert.equal(ui.results[1].scrolledIntoView, true);

    ui.input.dispatch('keydown', {
        key: 'Enter',
        preventDefault() {
            this.defaultPrevented = true;
        },
    });
    assert.equal(ui.results[1].clickCount, 1);
    assert.equal(ui.palette.hasAttribute('open'), false);
    assert.equal(ui.input.getAttribute('aria-expanded'), 'false');
    assert.equal(ui.input.getAttribute('aria-activedescendant'), null);
});

test('command palette reports empty searches and binds theme toggle without dialog methods', () => {
    const ui = createPalette();
    ui.openButton.click();
    assert.equal(ui.palette.hasAttribute('open'), true);

    ui.input.value = 'tidak ditemukan';
    ui.input.dispatch('input');
    assert.equal(ui.empty.hidden, false);
    assert.equal(ui.empty.getAttribute('role'), 'status');
    assert.equal(ui.empty.getAttribute('aria-live'), 'polite');
    assert.equal(ui.input.getAttribute('aria-activedescendant'), null);
    assert.ok(ui.results.every((item) => item.hidden));

    ui.themeButton.click();
    assert.equal(ui.window.cvTheme.toggleCount, 1);
});
