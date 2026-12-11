# Visual UML — CV Maker

Visual ini adalah view interaktif workspace untuk pemetaan arsitektur CV Maker. Ia menampilkan empat perspektif:

1. **Arsitektur** — browser, routes/filters, controllers, services, repositories, database, dan area domain.
2. **Alur utama** — trust boundary antara pengguna, aplikasi, storage, dan penyedia opsional.
3. **Keadaan** — lifecycle CV, payment, job match, dan soft deletion.
4. **ERD ringkas** — kelompok authentication, CV, jobs, aplikasi, dan payment.

## Lokasi

- Canvas extension: `../../../../.github/extensions/cv-maker-uml-visual/`
- Asset visual: folder ini
- State canvas: `cv-maker-uml-main.json`
- Dokumen ERD: `../ERD.md`
- ERD SVG detail: `../erd/`
- Paket UML lengkap: `../UML-COMPREHENSIVE.md`

## Paket SVG mandiri

- `uml/use-case.svg` — actor/use case
- `uml/overview.svg` — architecture/component overview
- `uml/sequences.svg` — CV, AI, jobs, dan payment sequences
- `uml/states.svg` — lifecycle CV/payment/match/application
- `uml/deployment.svg` — deployment and trust boundaries
- `uml/classes.svg` — key controller/service/library classes

## Regenerasi Use Case

Use case digenerasi dari source-of-truth di `scripts/generate-uml-use-case.cjs`.

```powershell
npm run uml:generate
```

Generator tersebut mempertahankan tiga actor primer (`Pengunjung`, `Pengguna`, `Admin Pembayaran`) dan tiga actor eksternal (`Ollama`, `Jooble`, `SMTP`). Actor eksternal tidak boleh dihapus hanya karena optional: mereka merupakan trust boundary dan harus tetap ditampilkan sebagai penyedia/layanan luar.

## Bukti dan batas klaim

Visual ini diturunkan dari routes, controllers, services, migration, dan dokumen audit repository. Bukan bukti deployment production, live PostgreSQL/Supavisor, SMTP, Jooble, Ollama, atau penetration testing.

- RLS tidak boleh dianggap sebagai isolasi pemilik: application authorization tetap wajib.
- Soft deletion tidak membuktikan hard delete, penghapusan file, atau penghapusan backup.
- Alur payment adalah manual; bukti yang disetujui bukan bukti settlement gateway.
- Persetujuan AI/job adalah boundary fungsi; bukti deployment tidak menyimpulkan retensi provider atau runtime.

## Hasil pengujian Ollama

Ringkasan live dan regresi tersedia di [OLLAMA-E2E-TEST.md](../OLLAMA-E2E-TEST.md). Panduan pemasangan Windows tersedia di [OLLAMA-WINDOWS-SETUP.md](../OLLAMA-WINDOWS-SETUP.md). Ollama 0.40.21, model `qwen2.5:3b`, `/api/tags`, dan `/api/chat` kini terverifikasi lokal. 28 PHPUnit tests dan 203 assertions lulus, termasuk fallback ATS non-empty.

## Input cerita dari file dan suara

Wizard AI mendukung unggah `.txt`, `.md`, `.markdown`, `.csv`, `.json`, `.rtf`, dan `.docx` hingga 2 MB. Ekstraksi terjadi saat submission dan isi digabung dengan cerita tanpa menyimpan file sebagai lampiran.

Speech-to-text menggunakan Web Speech API browser untuk Bahasa Indonesia. Dukungan bergantung pada peramban dan dapat melibatkan pemrosesan penyedia browser, bukan Ollama. Tidak ada audio yang disimpan aplikasi.
