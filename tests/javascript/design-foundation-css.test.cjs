const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');

const css = fs.readFileSync(
    path.resolve(__dirname, '..', '..', 'public', 'assets', 'css', 'app.css'),
    'utf8',
);

function luminance(hex) {
    const channels = hex.match(/[\da-f]{2}/gi).map((channel) => Number.parseInt(channel, 16) / 255);
    const linear = channels.map((channel) => (
        channel <= 0.04045 ? channel / 12.92 : ((channel + 0.055) / 1.055) ** 2.4
    ));

    return (0.2126 * linear[0]) + (0.7152 * linear[1]) + (0.0722 * linear[2]);
}

test('compiled dark theme overrides status palette tokens used by alert utilities', () => {
    const darkTheme = css.match(/html\[data-theme="dark"\]\s*\{([^}]*)\}/);
    assert.ok(darkTheme, 'compiled stylesheet must include the dark theme token block');

    const paletteShades = {
        red: ['50', '700', '800', '900'],
        green: ['50', '700', '800', '900', '950'],
        amber: ['50', '700', '900', '950'],
    };
    const tokens = {};

    for (const [palette, shades] of Object.entries(paletteShades)) {
        for (const shade of shades) {
            const token = `--color-${palette}-${shade}`;
            const value = darkTheme[1].match(new RegExp(`${token}:\\s*(#[\\da-f]{6});`, 'i'));
            assert.ok(value, `dark theme must override ${token}`);
            tokens[token] = value[1];
        }
    }

    for (const [className, property, token] of [
        ['bg-red-50', 'background-color', '--color-red-50'],
        ['text-red-900', 'color', '--color-red-900'],
        ['bg-green-50', 'background-color', '--color-green-50'],
        ['text-green-950', 'color', '--color-green-950'],
        ['bg-amber-50', 'background-color', '--color-amber-50'],
        ['text-amber-950', 'color', '--color-amber-950'],
    ]) {
        assert.match(
            css,
            new RegExp(`\\.${className}\\s*\\{[^}]*${property}:\\s*var\\(${token}\\)`, 's'),
            `compiled .${className} utility must use ${token}`,
        );
    }

    for (const [palette, textShades] of Object.entries({
        red: ['800', '900'],
        green: ['800', '900', '950'],
        amber: ['900', '950'],
    })) {
        const background = luminance(tokens[`--color-${palette}-50`]);
        for (const shade of textShades) {
            const foreground = luminance(tokens[`--color-${palette}-${shade}`]);
            const contrast = (Math.max(background, foreground) + 0.05) /
                (Math.min(background, foreground) + 0.05);
            assert.ok(
                contrast >= 4.5,
                `${palette}-${shade} text must meet WCAG AA contrast on dark ${palette}-50`,
            );
        }
    }
});

test('homepage hero surfaces follow the active color theme', () => {
    assert.match(css, /\.home-hero\s*\{[^}]*background:\s*var\(--color-paper\)/s);
    assert.match(css, /\.home-hero__art\s*\{[^}]*background:\s*var\(--color-canvas\)[^}]*background-image:\s*none/s);
    assert.doesNotMatch(css, /\.home-hero__art::before\s*\{/);
});

test('ATS Classic theme thumbnails use a centered monochrome document hierarchy', () => {
    assert.match(css, /\.theme-preview--featured \.theme-preview__page\s*\{[^}]*max-width:\s*20rem/s);
    assert.match(css, /\.theme-preview--featured \.theme-preview__page\[data-theme="ats-classic"\]\s*\{[^}]*min-height:\s*28\.25rem/s);
    assert.match(css, /\.theme-preview__page\[data-theme="ats-classic"\] \.theme-preview__header\s*\{[^}]*justify-items:\s*center[^}]*text-align:\s*center/s);
    assert.match(css, /\.theme-preview__page\[data-theme="ats-classic"\] \.theme-preview__header::after\s*\{[^}]*display:\s*none/s);
    assert.match(css, /\.theme-preview__page\[data-theme="ats-classic"\] \.theme-preview__label\s*\{[^}]*text-transform:\s*none/s);
    assert.match(css, /\.theme-preview__page\[data-theme="ats-classic"\] \.theme-preview__sample-name\s*\{[^}]*text-transform:\s*uppercase/s);
    assert.match(css, /\.theme-preview__page\[data-theme="ats-classic"\] \.theme-preview__sample-entry ul\s*\{[^}]*list-style:\s*disc/s);
    assert.match(css, /@media \(max-width:\s*639px\)[\s\S]*?\.theme-preview--featured \.theme-preview__page\[data-theme="ats-classic"\][\s\S]*?min-height:\s*16rem/);
});

test('compiled application styles use the Atelier palette and local fonts', () => {
    assert.match(css, /--color-canvas:\s*#f4f0e8/i);
    assert.match(css, /--color-paper:\s*#fffdfa/i);
    assert.match(css, /--color-ink:\s*#1a1a1a/i);
    assert.match(css, /--color-accent-700:\s*#a98b4f/i);
    assert.match(css, /--font-sans:[^;]*Inter Variable/);
    assert.match(css, /--font-display:[^;]*Newsreader Variable/);
    assert.match(css, /font-family:\s*"Inter Variable"/);
    assert.match(css, /font-family:\s*"Newsreader Variable"/);

    const fontDirectory = path.resolve(__dirname, '..', '..', 'public', 'assets', 'fonts');
    for (const file of [
        'inter-latin-wght-normal.woff2',
        'inter-latin-ext-wght-normal.woff2',
        'newsreader-latin-wght-normal.woff2',
        'newsreader-latin-ext-wght-normal.woff2',
        'OFL-Inter.txt',
        'OFL-Newsreader.txt',
    ]) {
        assert.ok(fs.existsSync(path.join(fontDirectory, file)), `missing local font asset ${file}`);
    }
});

test('brass primary buttons keep readable ink text in both themes', () => {
    const darkTheme = css.match(/html\[data-theme="dark"\]\s*\{([^}]*)\}/);
    assert.ok(darkTheme, 'compiled stylesheet must include dark theme tokens');

    const lightTheme = css.match(/html:not\(\[data-theme="dark"\]\)\s*\{([^}]*)\}/);
    assert.ok(lightTheme, 'compiled stylesheet must include light button tokens');

    for (const theme of [lightTheme[1], darkTheme[1]]) {
        const background = theme.match(/--color-accent-button:\s*(#[\da-f]{6});/i);
        const hover = theme.match(/--color-accent-button-hover:\s*(#[\da-f]{6});/i);
        const foreground = theme.match(/--color-accent-button-text:\s*(#[\da-f]{6});/i);
        assert.ok(background, 'theme must define the brass button surface');
        assert.ok(hover, 'theme must define the brass hover surface');
        assert.ok(foreground, 'theme must define the button text color');

        for (const surface of [background[1], hover[1]]) {
            const contrast = (luminance(surface) + 0.05) / (luminance(foreground[1]) + 0.05);
            assert.ok(contrast >= 4.5, 'brass button text must meet WCAG AA');
        }
    }

    assert.match(
        css,
        /html\s+\.bg-accent-700\.text-white,[\s\S]*?background-color:\s*var\(--color-accent-button\)[\s\S]*?color:\s*var\(--color-accent-button-text\)/,
    );
    assert.match(
        css,
        /html\[data-theme="dark"\]\s+\.bg-accent-700\.text-white:hover,[\s\S]*?background-color:\s*var\(--color-accent-button-hover\)/,
    );
});

test('mobile form fields use readable text without triggering browser zoom', () => {
    const mobileBlockStart = css.lastIndexOf('@media (max-width: 639px)');
    const formRuleStart = css.indexOf('input:not([type="hidden"])', mobileBlockStart);
    const formRuleEnd = css.indexOf('}', formRuleStart);

    assert.ok(mobileBlockStart >= 0, 'mobile breakpoint must exist in the compiled stylesheet');
    assert.ok(formRuleStart > mobileBlockStart, 'mobile form control rules must be present in the compiled stylesheet');
    const formRule = css.slice(formRuleStart, formRuleEnd);
    assert.ok(formRuleEnd > formRuleStart, 'mobile form control rule must be closed');
    assert.match(formRule, /select/);
    assert.match(formRule, /textarea/);
    assert.match(formRule, /font-size:\s*1rem/);
    assert.match(formRule, /:not\(\[type="checkbox"\]\)/);
    assert.match(formRule, /:not\(\[type="radio"\]\)/);
});
