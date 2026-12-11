const fs = require('node:fs');
const path = require('node:path');

const root = path.resolve(__dirname, '..');
const output = path.join(root, 'docs', 'audit', 'uml-visual', 'uml', 'use-case.svg');

const actors = [
  { name: 'Pengunjung', detail: 'tanpa autentikasi', y: 300, fill: '#E8DFC8' },
  { name: 'Pengguna', detail: 'terautentikasi', y: 700, fill: '#E8DFC8' },
  { name: 'Admin Pembayaran', detail: 'guard email admin', y: 1100, fill: '#E8DFC8' },
];

const providers = [
  { name: 'Ollama', detail: 'lokal · AI opsional', y: 620, fill: '#D7E1DC', target: [1040, 860] },
  { name: 'Jooble', detail: 'provider · pencarian', y: 930, fill: '#D7E1DC', target: [1890, 860] },
  { name: 'SMTP', detail: 'reset · notifikasi', y: 1240, fill: '#D7E1DC', target: [1310, 326] },
];

const packages = [
  {
    title: '01 · ACCOUNT & PUBLIC ACCESS',
    x: 360, y: 220, w: 1680, h: 220, fill: '#FAF8F2',
    cases: [
      ['Akses publik', 'beranda · metadata · health', 500, 326],
      ['Registrasi', 'account + Shield', 770, 326],
      ['Login / logout', 'session · CSRF', 1040, 326],
      ['Reset kata sandi', 'token · expiry', 1310, 326],
      ['Kelola password', 'credential invalidation', 1580, 326],
      ['Magic-link verify', 'alternative sign-in', 1850, 326],
    ],
  },
  {
    title: '02 · CV AUTHORING & RENDERING',
    x: 360, y: 470, w: 1680, h: 250, fill: '#F7F3E8',
    cases: [
      ['Buat / gandakan CV', 'owner-scoped', 500, 590],
      ['Edit delapan langkah', 'profil · section · urutan', 770, 590],
      ['Autosave / validasi', 'throttle · partial save', 1040, 590],
      ['Kelola foto', 'upload · replace · tampil', 1310, 590],
      ['Pratinjau tema', 'kertas · halaman · A4', 1580, 590],
      ['Soft-delete CV', 'bukan hard erase', 1850, 590],
      ['Hitung halaman', 'Dompdf · rate limit', 1040, 670],
      ['Unduh PDF', 'authorization · payment gate', 1310, 670],
    ],
  },
  {
    title: '03 · OPTIONAL AI DRAFTING',
    x: 360, y: 750, w: 820, h: 300, fill: '#F2F6F3',
    cases: [
      ['Masukkan cerita', 'profil · peran · fakta', 500, 860],
      ['Berikan consent', 'sanitasi PII best-effort', 770, 860],
      ['Generate draft', 'Ollama · throttle 5/60s', 1040, 860],
      ['Unggah file cerita', 'TXT · MD · CSV · JSON · RTF · DOCX', 500, 960],
      ['Speech-to-text', 'Web Speech API · id-ID', 770, 960],
      ['Review & refine', 'draft transient', 1040, 960],
    ],
  },
  {
    title: '04 · JOB SEARCH & APPLICATION TRACKING',
    x: 1210, y: 750, w: 830, h: 300, fill: '#F4F6F7',
    cases: [
      ['Consent pencarian', 'grant / revoke per-CV', 1350, 860],
      ['Kelola preferensi', 'title · lokasi · remote', 1620, 860],
      ['Refresh lowongan', 'normalize · score', 1890, 860],
      ['Save / hide match', 'status match', 1350, 960],
      ['Tracker lamaran', 'status · catatan · event', 1620, 960],
      ['Insight skill gap', 'bukan hasil placement', 1890, 960],
    ],
  },
  {
    title: '05 · MANUAL DOWNLOAD PAYMENT',
    x: 360, y: 1080, w: 1680, h: 270, fill: '#F8F2EC',
    cases: [
      ['Buka checkout', 'QR · harga · status', 500, 1190],
      ['Unggah bukti', 'gambar · owner scope', 770, 1190],
      ['Kelola antrean', 'admin guard', 1040, 1190],
      ['Approve / reject', 'status · review note', 1310, 1190],
      ['Kelola QR', 'gambar manual statis', 1580, 1190],
      ['Unduh PDF', 'approved only', 1850, 1190],
      ['Tunggu pending', 'tidak otomatis settled', 1040, 1280],
    ],
  },
];

function escapeXml(value) {
  return String(value)
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&apos;');
}

function actorSvg(actor, x) {
  const y = actor.y;
  return `
  <g class="sans">
    <g transform="translate(${x},${y})">
      <circle cx="0" cy="-64" r="30" fill="${actor.fill}" stroke="#1A1A1A" stroke-width="2"/>
      <line x1="0" y1="-34" x2="0" y2="42" class="actor"/>
      <line x1="-42" y1="-10" x2="42" y2="-10" class="actor"/>
      <line x1="0" y1="42" x2="-38" y2="94" class="actor"/>
      <line x1="0" y1="42" x2="38" y2="94" class="actor"/>
      <text x="0" y="126" text-anchor="middle" font-size="17" font-weight="700">${escapeXml(actor.name)}</text>
      <text x="0" y="150" text-anchor="middle" font-size="13" fill="#756F63">${escapeXml(actor.detail)}</text>
    </g>
  </g>`;
}

function caseSvg(title, detail, x, y) {
  return `
  <ellipse cx="${x}" cy="${y}" rx="112" ry="48" fill="#FFFFFF" stroke="#1A1A1A"/>
  <text x="${x}" y="${y - 5}" class="sans" text-anchor="middle" font-size="15">${escapeXml(title)}</text>
  <text x="${x}" y="${y + 16}" class="sans" text-anchor="middle" font-size="13" fill="#756F63">${escapeXml(detail)}</text>`;
}

function packageSvg(pkg) {
  const cases = pkg.cases.map(([title, detail, x, y]) => caseSvg(title, detail, x, y)).join('\n');
  return `
  <rect x="${pkg.x}" y="${pkg.y}" width="${pkg.w}" height="${pkg.h}" rx="8" fill="${pkg.fill}" stroke="#C9C2B5"/>
  <text x="${pkg.x + 24}" y="${pkg.y + 32}" class="mono" font-size="14" font-weight="700">${escapeXml(pkg.title)}</text>
${cases}`;
}

const actorMarkup = actors.map((actor) => actorSvg(actor, 170)).join('\n');
const providerMarkup = providers.map((provider) => actorSvg(provider, 2250)).join('\n');
const packageMarkup = packages.map(packageSvg).join('\n');

const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="2400" height="1500" viewBox="0 0 2400 1500" role="img" aria-labelledby="title desc">
  <title id="title">CV Maker — Formal Use Case Diagram</title>
  <desc id="desc">Generated from the repository-grounded UML use-case actor and package manifest.</desc>
  <defs>
    <style>
      .serif{font-family:Georgia,'Times New Roman',serif;fill:#1A1A1A}
      .sans{font-family:Inter,Arial,sans-serif;fill:#1A1A1A}
      .mono{font-family:Consolas,'Courier New',monospace;fill:#756F63}
      .assoc{fill:none;stroke:#756F63;stroke-width:2}
      .actor{fill:none;stroke:#1A1A1A;stroke-width:3}
    </style>
  </defs>

  <rect width="2400" height="1500" fill="#F4F0E8"/>
  <text x="72" y="78" class="serif" font-size="48">Use Case — CV Maker</text>
  <text x="74" y="112" class="sans" font-size="17" fill="#756F63">Actor primer · boundary aplikasi · use case domain · provider opsional</text>

  <rect x="330" y="150" width="1760" height="1260" rx="12" fill="#FFFEFA" stroke="#1A1A1A" stroke-width="2"/>
  <text x="358" y="188" class="sans" font-size="21" font-weight="700">CV MAKER APPLICATION</text>

${actorMarkup}
${packageMarkup}
${providerMarkup}

  <g class="assoc">
    <line x1="220" y1="300" x2="388" y2="326"/>
    <line x1="220" y1="700" x2="388" y2="590"/>
    <line x1="220" y1="700" x2="388" y2="860"/>
    <line x1="220" y1="700" x2="1238" y2="860"/>
    <line x1="220" y1="700" x2="388" y2="1190"/>
    <line x1="220" y1="1100" x2="928" y2="1190"/>
  </g>

  <g class="assoc">
    <line x1="1152" y1="860" x2="2208" y2="620"/>
    <line x1="2002" y1="860" x2="2208" y2="930"/>
    <line x1="1422" y1="326" x2="2208" y2="1240"/>
  </g>

  <rect x="72" y="1434" width="2256" height="44" rx="6" fill="#FFFEFA" stroke="#C9C2B5"/>
  <text x="94" y="1462" class="sans" font-size="13" fill="#756F63">Scope: working-tree routes/services. Tidak membuktikan live SMTP, Jooble contract, Ollama retention, atau production readiness.</text>
</svg>
`;

fs.mkdirSync(path.dirname(output), { recursive: true });
fs.writeFileSync(output, svg, 'utf8');
console.log(output);
