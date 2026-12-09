const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

const stylesheetPath = path.join(__dirname, '..', '..', 'public', 'assets', 'css', 'cv-ats-classic.css');

test('ATS Classic stylesheet contains its document tokens and print rules', () => {
    const css = fs.readFileSync(stylesheetPath, 'utf8');
    const fontDirectory = path.join(__dirname, '..', '..', 'public', 'assets', 'fonts');

    for (const token of ['--cv-font', '--cv-ink', '--cv-link', '--cv-body', '--cv-lh', '--cv-gap']) {
        assert.ok(css.includes(token), `Missing CSS token: ${token}`);
    }

    assert.match(css, /@page\s*\{[^}]*size:\s*A4;[^}]*margin:\s*25\.4mm;/s);
    assert.match(css, /\.cv-ats__name\s*\{[^}]*font-size:\s*23pt;/s);
    assert.match(css, /--cv-heading:\s*17pt/);
    assert.match(css, /\.cv-ats--compact\s+\.cv-ats__section-title\s*\{[^}]*font-size:\s*14pt;/s);
    assert.match(css, /\.cv-ats__header\s*\{[^}]*padding-top:\s*18pt;/s);
    assert.match(css, /\.cv-ats__entry\s*\{[^}]*break-inside:\s*avoid;/s);
    assert.match(css, /\.cv-ats__list li\s*\{[^}]*orphans:\s*2;[^}]*widows:\s*2;/s);
    assert.match(css, /font-family:\s*Arimo;/);
    assert.match(css, /arimo-latin-400-normal\.woff/);
    assert.match(css, /arimo-latin-700-normal\.woff/);
    assert.ok(fs.existsSync(path.join(fontDirectory, 'arimo-latin-400-normal.woff')));
    assert.ok(fs.existsSync(path.join(fontDirectory, 'arimo-latin-700-normal.woff')));
    assert.match(
        fs.readFileSync(path.join(fontDirectory, 'OFL-Arimo.txt'), 'utf8'),
        /SIL OPEN FONT LICENSE Version 1\.1/,
    );
    assert.ok(fs.existsSync(path.join(__dirname, '..', '..', 'resources', 'fonts', 'arimo-regular.ttf')));
    assert.ok(fs.existsSync(path.join(__dirname, '..', '..', 'resources', 'fonts', 'arimo-bold.ttf')));
});

test('ATS Classic page styles stay scoped away from the application shell', () => {
    const css = fs.readFileSync(stylesheetPath, 'utf8');
    const shellStylesheet = fs.readFileSync(path.join(__dirname, '..', '..', 'public', 'assets', 'css', 'app.css'), 'utf8');
    const printStyles = css.slice(css.lastIndexOf('@media print'));

    assert.doesNotMatch(css, /^\s*(?:html|body)\s*[{,]/m);
    assert.doesNotMatch(css, /^\s*:\w+/m);
    assert.match(printStyles, /\.cv-ats\s*\{[^}]*font-family:\s*Arimo/s);
    assert.match(printStyles, /\.cv-ats\.cv-sheet\s*\{/);
    assert.doesNotMatch(shellStylesheet, /\.cv-ats(?:__|--|\s|\.)/);
});
