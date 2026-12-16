const fs = require('node:fs');
const path = require('node:path');

const root = path.resolve(__dirname, '..');
const assets = path.resolve(root, 'public', 'assets', 'js');
fs.mkdirSync(assets, { recursive: true });
fs.copyFileSync(
    path.resolve(root, 'resources', 'js', 'payment-notifications.js'),
    path.resolve(assets, 'payment-notifications.js'),
);
