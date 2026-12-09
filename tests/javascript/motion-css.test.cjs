const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');

const css = fs.readFileSync(
    path.resolve(__dirname, '..', '..', 'public', 'assets', 'css', 'app.css'),
    'utf8',
);
const motionSource = fs.readFileSync(
    path.resolve(__dirname, '..', '..', 'resources', 'css', 'motion.css'),
    'utf8',
);

test('compiled stylesheet includes progressive page and builder transitions', () => {
    assert.match(css, /@view-transition\s*\{\s*navigation:\s*auto;/);
    assert.match(css, /\.motion-builder-step\.is-active\s*\{[^}]*animation:[^;]*builder-step-enter/s);
    assert.match(css, /@keyframes builder-step-enter/);
});

test('Alpine visibility and motion remain compatible with the strict style attribute policy', () => {
    const views = fs.readdirSync(path.resolve(__dirname, '..', '..', 'app', 'Views'), { recursive: true })
        .filter((file) => file.endsWith('.php'))
        .map((file) => fs.readFileSync(path.resolve(__dirname, '..', '..', 'app', 'Views', file), 'utf8'))
        .join('\n');
    const layout = fs.readFileSync(
        path.resolve(__dirname, '..', '..', 'app', 'Views', 'layouts', 'main.php'),
        'utf8',
    );

    assert.doesNotMatch(views, /\bx-show\s*=/);
    assert.doesNotMatch(views, /\bx-transition:/);
    assert.match(views, /\bx-bind:hidden\s*=/);
    assert.match(layout, /name="htmx-config" content='\{"includeIndicatorStyles":false\}'/);
    assert.match(css, /\.htmx-indicator\s*\{[^}]*visibility:\s*hidden/);
    assert.match(motionSource, /\.theme-drawer-backdrop\.is-open/);
    assert.match(motionSource, /\.motion-export-dialog\.is-open/);
});

test('compiled stylesheet includes a bounded transition for user theme changes', () => {
    assert.match(css, /html\.theme-transitioning::view-transition-old\(root\)/);
    assert.match(css, /html\.theme-transitioning::view-transition-new\(root\)/);
    assert.match(css, /motion-theme-exit\s+var\(--duration-instant\)/);
    assert.match(css, /motion-theme-enter\s+var\(--duration-fast\)/);
});

test('compiled stylesheet exposes motion tokens, keyframes, and reusable utilities', () => {
    assert.match(css, /--dur-instant:\s*90ms/);
    assert.match(css, /--dur-fast:\s*180ms/);
    assert.match(css, /--dur-base:\s*320ms/);
    assert.match(css, /--dur-slow:\s*480ms/);
    assert.match(css, /--dur-page:\s*560ms/);
    assert.match(css, /--stagger:\s*45ms/);
    for (const keyframe of ['fade-rise', 'fade-in', 'reveal-mask', 'draw-line', 'soft-pulse']) {
        assert.match(css, new RegExp(`@keyframes ${keyframe}`));
    }
    assert.match(css, /\.reveal-stagger > \*/);
    assert.match(css, /\.hover-lift/);
    assert.match(css, /\.press/);
});

test('compiled stylesheet includes named transitions, the navigation line, and directional AI motion', () => {
    for (const transitionSelector of [
        '::view-transition-group(top-bar)',
        '::view-transition-old(page-title)',
        '::view-transition-new(page-content)',
        '::view-transition-new(cv-preview)',
    ]) {
        assert.ok(css.includes(transitionSelector));
    }
    assert.match(css, /\.motion-progress-line\.is-running/);
    assert.match(css, /\.motion-progress-fill\s*\{[^}]*transform:\s*scaleX/s);
    assert.match(css, /\.ai-wizard-page\.ai-wizard-entering\[data-motion-direction="forward"\]/);
    assert.match(css, /html\.ai-wizard-backward::view-transition-old\(page-content\)/);
    assert.match(css, /--duration-tooltip-delay:\s*300ms/);
    assert.match(css, /\.auth-paper\s*\{[^}]*animation:\s*fade-rise var\(--duration-slow\)/s);
});

test('motion transitions do not animate layout, color, or shadow properties', () => {
    assert.doesNotMatch(
        motionSource,
        /transition(?:-property)?\s*:[^;]*(?:color|background-color|border-color|outline-color|width|height|grid-template-rows|box-shadow|stroke-dashoffset)\s*(?:,|var\()/,
    );
});

test('card lift is limited to hover devices without reduced-motion preference', () => {
    assert.match(
        css,
        /@media\s*\(hover:\s*hover\)\s*and\s*\(prefers-reduced-motion:\s*no-preference\)[\s\S]*?\.motion-card:hover,[\s\S]*?\.theme-card:hover[\s\S]*?transform:\s*translateY\(-2px\)/,
    );
});

test('action icon movement supports hover and keyboard focus without affecting reduced motion', () => {
    assert.match(css, /\.motion-action-icon\s*\{[\s\S]*?transition:\s*transform/);
    assert.match(
        css,
        /@media\s*\(hover:\s*hover\)\s*and\s*\(prefers-reduced-motion:\s*no-preference\)[\s\S]*?\.motion-action:hover \.motion-action-icon,[\s\S]*?\.motion-action:focus-visible \.motion-action-icon[\s\S]*?transform:\s*translateX\(0\.125rem\)/,
    );
});

test('compiled reduced-motion rules suppress nonessential movement', () => {
    assert.match(
        css,
        /@media\s*\(prefers-reduced-motion:\s*reduce\)[\s\S]*?transition-duration:\s*0\.01ms !important/,
    );
    assert.match(
        css,
        /@media\s*\(prefers-reduced-motion:\s*reduce\)[\s\S]*?\.motion-card:hover[\s\S]*?transform:\s*none/,
    );
    assert.match(
        css,
        /@media\s*\(prefers-reduced-motion:\s*reduce\)[\s\S]*?\.theme-card:hover[\s\S]*?transform:\s*none/,
    );
    assert.match(
        css,
        /@media\s*\(prefers-reduced-motion:\s*reduce\)[\s\S]*?html\.motion-ready \.reveal-stagger > \*[\s\S]*?transform:\s*none/,
    );
});

test('toast region stays within the viewport on narrow screens', () => {
    assert.match(
        motionSource,
        /\.motion-toast-region\s*\{[^}]*max-width:\s*calc\(100vw - 2rem\);[^}]*right:\s*1rem;[^}]*width:\s*min\(24rem, calc\(100vw - 2rem\)\);/s,
    );
});
