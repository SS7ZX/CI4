# Ollama Lokal untuk CV Maker — Setup Windows

Dokumen ini menjelaskan cara memasang, mengaktifkan, memverifikasi, dan memanfaatkan Ollama secara lokal untuk fitur AI CV Maker pada Windows.

## Status lingkungan yang sudah diverifikasi

Pada pemeriksaan 11 Desember 2026:

- Ollama terpasang pada Windows melalui `winget`.
- Versi terpasang: `0.40.21`.
- Executable: `%LOCALAPPDATA%\Programs\Ollama\ollama.exe`.
- Runtime API: `http://127.0.0.1:11434`.
- Model terunduh: `qwen2.5:3b`.
- `/api/tags` lulus.
- `/api/chat` lulus dengan respons sintetis berbahasa Indonesia.
- Model probe berjalan `100% CPU` pada mesin ini; GPU tidak terbukti digunakan.

## 1. Pasang Ollama

Jalankan PowerShell dan unduh paket resmi:

```powershell
winget install --id Ollama.Ollama --exact --accept-package-agreements --accept-source-agreements
```

Verifikasi executable:

```powershell
Get-Command ollama
ollama --version
```

Jika executable belum dikenali setelah instalasi, tutup dan buka ulang PowerShell/VS Code agar `PATH` diperbarui.

## 2. Jalankan Ollama API

Ollama desktop Windows biasanya menjalankan server secara otomatis. Untuk memastikan:

```powershell
ollama serve
```

Buka terminal lain. Jangan menutup terminal `ollama serve` bila Ollama tidak berjalan sebagai tray/app service pada mesin Anda.

Pastikan proses berjalan:

```powershell
Get-Process ollama -ErrorAction SilentlyContinue
```

Probe endpoint:

```powershell
Invoke-RestMethod http://127.0.0.1:11434/api/tags
```

Hasil sehat berisi daftar model. Jika koneksi ditolak, tunggu proses Ollama siap, jalankan ulang `ollama serve`, atau restart Ollama Desktop.

## 3. Unduh model

Model aplikasi default adalah:

```text
qwen2.5:3b
```

Unduh:

```powershell
ollama pull qwen2.5:3b
```

Periksa model:

```powershell
ollama list
```

Model dapat menempati sekitar beberapa gigabyte tergantung platform. Hasil akhir model bukan milik repository dan disimpan pada lokasi model Ollama.

Model lain dapat dipilih, tetapi harus mendukung output JSON terstruktur dan Bahasa Indonesia dengan cukup baik. Setelah mengganti model, ubah `CV_AI_MODEL` dan jalankan ulang aplikasi.

## 4. Aktifkan fitur di CV Maker

Buka `.env` di root repository. Jangan bagikan isi `.env`; file dapat berisi SMTP credential.

Tambahkan atau pastikan nilai berikut:

```ini
CV_AI_ENABLED=true
CV_AI_OLLAMA_URL='http://127.0.0.1:11434'
CV_AI_MODEL='qwen2.5:3b'
CV_AI_TIMEOUT_SECONDS=90
CV_AI_HEALTH_TIMEOUT_SECONDS=3
```

Default source code sudah mengarah ke:

```text
http://127.0.0.1:11434
qwen2.5:3b
90 detik
3 detik
```

Nilai AI dimuat oleh `app/Config/CvAi.php`.

## 5. Jalankan CV Maker

Di root repository:

```powershell
php spark serve --host 127.0.0.1 --port 8080
```

Buka:

```text
http://127.0.0.1:8080/
```

Untuk menghentikan server CV Maker, fokuskan terminal server lalu tekan `Ctrl+C`.

## 6. Verifikasi status dari aplikasi

Health aplikasi:

```powershell
Invoke-RestMethod http://127.0.0.1:8080/healthz
```

Hasil sehat:

```json
{
  "status": "ok",
  "service": "cv-maker"
}
```

Dashboard:

```text
GET /dashboard
```

Tanpa login harus redirect ke `/login`. Setelah login, dashboard menampilkan status AI:

- **Siap digunakan**: runtime reachable dan model terpasang.
- **Model belum tersedia**: runtime reachable tetapi model tidak cocok.
- **Runtime tidak tersedia**: endpoint tidak reachable.
- **Belum diaktifkan**: `CV_AI_ENABLED=false`.

## 7. Jalankan browser flow AI

Gunakan akun dan data sintetis, bukan data pribadi nyata.

1. Login atau daftar akun.
2. Buka dashboard.
3. Pilih **Mulai draf dengan AI lokal**.
4. Isi nama sintetis, target pekerjaan, dan info kontak sintetis.
5. Masukkan cerita sintetis.
6. Opsional tambahkan:
   - file `.txt`, `.md`, `.markdown`, `.csv`, `.json`, `.rtf`, atau `.docx`;
   - atau speech-to-text melalui tombol mikrofon browser.
7. Tinjau pemeriksaan data pribadi.
8. Berikan consent.
9. Klik **Buat draf untuk ditinjau**.
10. Tunggu SSE/streaming selesai.
11. Tinjau seluruh headline, ringkasan, pengalaman, pendidikan, dan skill.
12. Pilih salah satu:
   - **Simpan CV**: hanya setelah hasil benar;
   - kembali/keluar: draft tidak dipersist oleh alur biasa.

Draft tidak disimpan sebelum aksi save eksplisit.

## 8. Verifikasi API Ollama langsung

Dengan model sudah warm:

```powershell
$body = @{
  model = 'qwen2.5:3b'
  stream = $false
  messages = @(
    @{ role = 'system'; content = 'Jawab ringkas dalam Bahasa Indonesia.' },
    @{ role = 'user'; content = 'Tuliskan satu kalimat sintetis tentang mengelola proyek.' }
  )
} | ConvertTo-Json -Depth 5

Invoke-RestMethod `
  -Uri 'http://127.0.0.1:11434/api/chat' `
  -Method Post `
  -ContentType 'application/json' `
  -Body $body `
  -TimeoutSec 180
```

Periksa bahwa `done=true` dan `message.content` berisi teks.

## 9. Jalankan test CV Maker

Test AI unit dan workflow:

```powershell
php -d extension=sqlite3 vendor/bin/phpunit --no-coverage tests/unit/CvAiTest.php tests/feature/CvAiWorkflowTest.php
```

Test JavaScript wizard:

```powershell
node --test tests/javascript/cv-ai-wizard.test.cjs
```

Hasil terverifikasi saat ini:

- PHP AI: 27 test, 188 assertions.
- JavaScript wizard: 3 test lulus.

PHP tests memakai mock/fakes untuk Ollama dan tidak membuktikan kualitas model live.

## 10. Speech-to-text browser

Fitur speech-to-text memakai Web Speech API peramban dengan Bahasa Indonesia.

Catatan:

- dukungan bergantung pada browser;
- biasanya memerlukan izin mikrofon;
- sebagian browser dapat mengirim audio ke penyedia pengenalan suara browser;
- audio tidak disimpan sebagai file oleh CV Maker;
- aplikasi hanya menerima transcript ke textarea;
- tetap lakukan pemeriksaan PII sebelum consent.

Speech-to-text bukan pemrosesan Ollama. Ollama hanya memproses teks cerita setelah review dan consent.

## 11. Unggah file cerita

Format yang didukung:

- `.txt`
- `.md`
- `.markdown`
- `.csv`
- `.json`
- `.rtf`
- `.docx`

Batas:

- maksimal 2 MB saat upload;
- isi file digabungkan dengan teks textarea;
- teks dibatasi 8.000 karakter;
- file tidak disimpan sebagai lampiran;
- isi melewati sanitasi PII dan consent sebelum dikirim ke Ollama.

## 12. Troubleshooting

### Ollama ditolak koneksi

```powershell
Get-Process ollama -ErrorAction SilentlyContinue
ollama serve
Invoke-RestMethod http://127.0.0.1:11434/api/tags
```

Jika tetap gagal, restart Ollama Desktop dan buka ulang terminal.

### Model belum tersedia

```powershell
ollama pull qwen2.5:3b
ollama list
```

Pastikan `CV_AI_MODEL` persis sesuai nama model.

### Dashboard menyatakan unavailable

Periksa:

- `CV_AI_ENABLED=true`;
- Ollama server berjalan;
- URL loopback benar;
- firewall tidak memblokir port lokal;
- `.env` tidak memiliki tipe/kuotasi yang salah.

### Request timeout

Pertama kali model dimuat dapat lambat. Coba:

```powershell
ollama run qwen2.5:3b "Jawab satu kalimat."
```

Setelah warm-up, gunakan kembali `/api/chat`. Jika tetap lambat:

- pilih model yang lebih kecil;
- pastikan CPU/RAM tersedia;
- naikkan `CV_AI_TIMEOUT_SECONDS`;
- jangan berjalan dengan banyak model Ollama sekaligus.

### Respons tidak valid

Periksa:

- model mendukung structured JSON/format;
- model tidak menghasilkan teks di luar JSON;
- story masih terkandung fakta sintetis yang cukup;
- `maximumOutputBytes=20000` tidak terlampaui.

### Peramban tidak mengenali suara

- gunakan browser yang mendukung Speech Recognition;
- periksa izin mikrofon;
- gunakan konteks localhost yang aman;
- gunakan Bahasa Indonesia `id-ID`;
- gunakan unggah file sebagai fallback.

## 13. Batas keamanan dan privasi

- Nama, email, telepon, kota, dan pola PII dikenali disamarkan best-effort.
- Sanitasi tidak menjamin seluruh PII terdeteksi.
- Ollama diproses sebagai trust boundary lokal tetapi logging dan retensi host tetap harus dicek operator.
- Host publik dan redirect Ollama dibatasi aplikasi.
- Live E2E browser belum membuktikan setiap browser, SSE, BFCache, atau fitur deployment.
- Jangan menyebarkan `.env`, token SMTP, atau data pengguna nyata.

## 14. Menutup lingkungan pengujian

Hentikan server CV Maker:

```text
Ctrl+C pada terminal php spark serve
```

Hentikan model dari memori bila diperlukan:

```powershell
ollama ps
```

Ollama Desktop dapat dibiarkan berjalan sebagai tray process atau ditutup dari tray aplikasi. Menutup Ollama mematikan endpoint `127.0.0.1:11434`.
