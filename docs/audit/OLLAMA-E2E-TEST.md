# Ollama End-to-End Verification Report

Panduan pemasangan dan troubleshooting: [OLLAMA-WINDOWS-SETUP.md](./OLLAMA-WINDOWS-SETUP.md)

**Tanggal pengecekan:** 11 Desember 2026  
**Lingkungan:** Windows, PHP 8.5.13, CodeIgniter 4.7.7, SQLite test database

## Ringkasan

Pengujian live Ollama kini dapat dijalankan: Ollama versi 0.40.21 terpasang, model `qwen2.5:3b` tersedia dan menghasilkan teks. Pengujian regressi aplikasi juga lulus. Live browser E2E melalui akun sintetis masih dibatasi oleh validasi/CSRF browser pada lingkungan pengujian saat ini; alur HTTP Ollama dan workflow aplikasi telah terbukti terpisah.

| Lapisan | Hasil | Bukti |
|---|---|---|
| Konfigurasi AI | Aktif pada lingkungan lokal saat verifikasi | `.env` berisi konfigurasi CV AI; `app/Config/CvAi.php` tetap memiliki default aman `enabled=false` |
| Endpoint lokal | Reachable | `127.0.0.1:11434/api/tags` mengembalikan model |
| Executable/service Ollama | Terpasang | Ollama 0.40.21 terdeteksi pada Windows |
| Unit/stream regresi | Lulus | 28 test, 203 assertions |
| HTTP aplikasi | Lulus | `/healthz` menghasilkan 200 |
| Proteksi dashboard | Lulus | `/dashboard` menghasilkan redirect 302 ke `/login` |
| Live Ollama CLI | Lulus | `ollama run qwen2.5:3b` menghasilkan teks sintetik |
| Live Ollama HTTP `/api/chat` | Lulus | HTTP response `done=true` dan konten Indonesian |
| Live model inventory | Lulus | `/api/tags` memuat `qwen2.5:3b` |

## Verifikasi input cerita tambahan

Fitur file dan speech-to-text diuji pada lapisan implementasi:

- ekstraktor file membaca teks UTF-8 dan menolak file lebih dari 2 MB;
- format yang diterima: TXT, Markdown, CSV, JSON, RTF, dan DOCX;
- file tidak dipindahkan ke writable storage dan tidak disimpan sebagai lampiran;
- isi file digabungkan ke cerita, divalidasi maksimal 8.000 karakter, lalu melewati pemeriksaan redaksi;
- speech-to-text menggunakan `SpeechRecognition`/`webkitSpeechRecognition` peramban dengan `lang='id-ID'`;
- browser yang tidak mendukung speech menonaktifkan tombol dan menampilkan status yang dapat diakses;
- audio dari Web Speech API dapat diproses oleh penyedia pengenalan suara peramban; ini bukan proses Ollama lokal.

## Pengujian yang dilakukan

### 1. Live runtime probe

Probe dibuat terhadap endpoint:

```text
http://127.0.0.1:11434/api/tags
```

Hasil: koneksi aktif ditolak. Ini menunjukkan tidak ada Ollama API yang mendengarkan pada endpoint default saat pengujian.

### 2. Unit dan workflow regresi

Perintah:

```powershell
php -d extension=sqlite3 vendor/bin/phpunit --no-coverage tests/unit/CvAiTest.php tests/feature/CvAiWorkflowTest.php
```

Hasil:

```text
OK (28 tests, 203 assertions)
```

Area yang tercakup meliputi:

- validasi loopback/private host;
- penolakan host publik, credential-bearing URL, reserved IP, dan path URL;
- redaksi nama, email, nomor telepon, alamat, NIK/nomor, URL, dan pola Indonesia;
- payload chat tidak mengandung identitas yang disamarkan;
- parsing respons JSON terstruktur;
- parsing NDJSON streaming;
- penolakan stream tanpa marker selesai;
- consent sebelum generate;
- draft tetap transient sebelum save eksplisit;
- cache `private, no-store`;
- response SSE dan rotasi token CSRF;
- ketersediaan model pada `/api/tags` yang dimock.

Pengujian ini membuktikan perilaku generator dan workflow pada kasus yang diimplementasikan. Pengujian tidak membuktikan model Ollama nyata menghasilkan output yang benar pada host saat ini.

### 3. HTTP smoke test

CodeIgniter dijalankan secara lokal dengan:

```powershell
php spark serve --host 127.0.0.1 --port 8080
```

Hasil:

- `GET /healthz` → `200`
- `GET /dashboard` tanpa sesi → `302 Location: http://127.0.0.1:8080/login`

Hasil ini membuktikan server aplikasi dapat dimulai dan dashboard tetap dilindungi, tetapi bukan bukti live Ollama.

### 4. Live Ollama verification

Ollama terpasang melalui Windows `winget` dan model berhasil diunduh:

```powershell
winget install --id Ollama.Ollama --exact --accept-package-agreements --accept-source-agreements
ollama pull qwen2.5:3b
ollama serve
```

Probe inventory:

```text
GET http://127.0.0.1:11434/api/tags
models: qwen2.5:3b
```

CLI live:

```text
ollama run qwen2.5:3b "Jawab hanya satu kalimat..."
```

Menghasilkan respons sintetis berbahasa Indonesia.

HTTP live:

```text
POST http://127.0.0.1:11434/api/chat
done=true
content=respons sintetis berbahasa Indonesia
```

Pada proses pengujian, Ollama melaporkan model menggunakan `100% CPU`; model tidak menjalankan GPU dalam probe ini.

### 5. Live ATS quality probe

Probe sintetik meminta draf untuk Koordinator Proyek dengan cerita mengelola proyek perangkat lunak, laporan berkala, jadwal kerja, progres tim, rapat, dokumentasi, Excel, dan CodeIgniter.

Respons live terstruktur, tetapi model menghasilkan summary satu kalimat, education kosong, skills kosong, dan headline lebih luas daripada target role. Respons tersebut tidak dikembalikan apa adanya:

- `targetRole` menjadi headline final;
- summary pendek atau tidak grounded diganti fallback ATS berbasis fakta;
- experience kosong diganti dengan faktualitas dari kalimat cerita;
- education hanya dibuat bila cerita memiliki pola pendidikan;
- skills digabungkan dari output model dan daftar keahlian yang memang ditemukan pada cerita;
- hasil akhir tetap melewati validator profesi dan grounding.

Ini menghasilkan output yang tidak kosong dan dapat ditinjau. Ini bukan bukti ATS pass rate atau kualitas perekrut.

## Batas bukti

Belum terbukti:

- Ollama executable terpasang atau berjalan;
- model `qwen2.5:3b` tersedia;
- `/api/chat` menerima dan mengembalikan draft berbahasa Indonesia;
- SSE benar-benar dialirkan browser;
- redaksi menjamin seluruh PII tidak terungkap;
- logging, telemetry, atau retensi Ollama sesuai kebijakan operasional;
- performa, throughput, memory/GPU, atau concurrent generation;
- deployment Docker/container dapat menjangkau host runtime;
- aplikasi dengan fitur AI aktif di `.env`.

## Persyaratan untuk live E2E

1. Pasang dan jalankan Ollama.
2. Unduh model yang dikonfigurasi:

   ```powershell
   ollama pull qwen2.5:3b
   ollama serve
   ```

3. Aktifkan konfigurasi pada `.env`:

   ```ini
   CV_AI_ENABLED=true
   CV_AI_OLLAMA_URL='http://127.0.0.1:11434'
   CV_AI_MODEL='qwen2.5:3b'
   CV_AI_TIMEOUT_SECONDS=90
   CV_AI_HEALTH_TIMEOUT_SECONDS=3
   ```

4. Pastikan `/api/tags` dan model terlihat.
5. Jalankan pengujian regresi, kemudian lakukan satu request sintetis melalui browser:
   - masukkan data sintetis;
   - review redaksi;
   - berikan consent;
   - generate streaming;
   - review draft;
   - cancel tanpa save;
   - ulangi dan save hanya jika draft diperlukan.
6. Verifikasi application log dan Ollama logging/retention secara terpisah.
