const fs = require('node:fs');
const path = require('node:path');

const root = path.resolve(__dirname, '..');
const source = path.resolve(root, 'node_modules', '@fontsource', 'arimo');
const destination = path.resolve(root, 'public', 'assets', 'fonts');
const files = [
    'files/arimo-latin-400-normal.woff',
    'files/arimo-latin-700-normal.woff',
    'LICENSE',
];

fs.mkdirSync(destination, { recursive: true });
fs.mkdirSync(path.resolve(root, 'resources', 'fonts'), { recursive: true });

for (const file of files) {
    const targetName = file === 'LICENSE' ? 'OFL-Arimo.txt' : path.basename(file);
    fs.copyFileSync(path.resolve(source, file), path.resolve(destination, targetName));
}

fs.copyFileSync(
    path.resolve(source, 'LICENSE'),
    path.resolve(root, 'resources', 'fonts', 'OFL-Arimo.txt'),
);
