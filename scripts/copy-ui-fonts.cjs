const fs = require('node:fs');
const path = require('node:path');

const root = path.resolve(__dirname, '..');
const destination = path.resolve(root, 'public', 'assets', 'fonts');
const fontFiles = [
    ['inter', 'inter-latin-wght-normal.woff2'],
    ['inter', 'inter-latin-ext-wght-normal.woff2'],
    ['newsreader', 'newsreader-latin-wght-normal.woff2'],
    ['newsreader', 'newsreader-latin-ext-wght-normal.woff2'],
];

fs.mkdirSync(destination, { recursive: true });

for (const [family, file] of fontFiles) {
    const source = path.resolve(root, 'node_modules', '@fontsource-variable', family, 'files', file);
    fs.copyFileSync(source, path.resolve(destination, file));
}

for (const family of ['inter', 'newsreader']) {
    const familyName = family[0].toUpperCase() + family.slice(1);
    fs.copyFileSync(
        path.resolve(root, 'node_modules', '@fontsource-variable', family, 'LICENSE'),
        path.resolve(destination, `OFL-${familyName}.txt`),
    );
}
