# Listener Notifikasi DANA Bisnis untuk Rekonsiliasi

Dokumen ini menjelaskan konfigurasi listener Android/MacroDroid sebagai alat bantu pencocokan pembayaran QRIS statis. Listener **bukan integrasi resmi DANA**, dan notifikasinya **tidak dapat membuktikan transaksi**. Server hanya mencatat kandidat; unduhan CV tetap terkunci sampai admin memeriksa transaksi di aplikasi DANA Bisnis dan menyetujui kandidat.

## Alur dan batas kepercayaan

1. Checkout membuat satu invoice aktif per CV dengan nominal dasar ditambah kode unik 1–999. Invoice berlaku sesuai `QRIS_EXPIRY_MINUTES` (default 30 menit).
2. MacroDroid meneruskan notifikasi dari package `id.dana.merchant` atau `id.dana` melalui HTTPS dan bearer secret.
3. Server memeriksa secret, package, arah transaksi, nominal, masa berlaku, serta hash payload berulang. Nominal yang cocok mengubah invoice menjadi `reported`, bukan `approved`.
4. Admin memeriksa transaksi yang sebenarnya di aplikasi DANA Bisnis. Hanya setelah admin menyetujui, aplikasi mengizinkan unduhan.
5. Nominal yang tidak cocok dicatat sebagai `UNMATCHED`; admin dapat menautkannya ke invoice sebagai kandidat, lalu memeriksa dan menyetujui secara terpisah.
6. Jika heartbeat terakhir lebih lama dari 10 menit, checkout menandai listener offline dan membuka formulir bukti manual.

Secret adalah bearer credential yang disimpan di perangkat MacroDroid. Kebocorannya memungkinkan pihak lain membuat kandidat palsu. Validasi nama package di server hanya memeriksa nilai teks dari payload, bukan identitas aplikasi Android. Karena itu:

- Jangan mengubah status otomatis menjadi lunas berdasarkan webhook.
- Gunakan HTTPS dengan sertifikat valid; jangan mengirim secret melalui HTTP.
- Batasi akses fisik/perangkat ke MacroDroid, jangan membagikan secret, dan rotasi secret setelah perangkat hilang atau konfigurasi dibagikan.
- Log menyimpan isi notifikasi terautentikasi untuk pemeriksaan admin. Batasi akses database dan tetapkan kebijakan retensi sebelum mengumpulkan notifikasi produksi.
- Integrasi DANA server-to-server dan verifikasi transaksi independen belum tersedia. Alur ini tidak boleh dipasarkan sebagai verifikasi otomatis atau konfirmasi pembayaran oleh DANA.

## Konfigurasi aplikasi

1. Jalankan migrasi dari root aplikasi:

   ```powershell
   php spark migrate --all
   ```

2. Atur `.env`:

   ```ini
   QRIS_BASE_AMOUNT = 15000
   QRIS_EXPIRY_MINUTES = 30
   DANA_MOBILE_WEBHOOK_SECRET = 'nilai-acak-minimal-32-karakter'
   ```

   Buat secret acak 256-bit di terminal tepercaya:

   ```powershell
   php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
   ```

   Simpan hasil hanya di `.env` dan MacroDroid. Jangan commit, kirim lewat chat, atau memasukkannya ke log. Endpoint menerima secret sepanjang minimal 32 karakter; bila secret kosong atau lebih pendek, endpoint merespons `503`.

3. Pastikan QRIS statis sudah diunggah lewat dashboard admin. Gambar dikelola aplikasi di penyimpanan privat; jangan mengubahnya menjadi URL publik berisi data pembayaran.
4. Akun admin harus tercantum di `CV_PAYMENT_ADMIN_EMAILS` sebagaimana alur pemeriksaan bukti yang sudah ada.

## MacroDroid: notifikasi pembayaran

Label menu MacroDroid dapat sedikit berubah antarversi. Gunakan pemilih **Magic Text** yang tersedia, bukan mengetik token substitusi yang belum tentu sama di versi aplikasi Anda.

1. Beri MacroDroid izin menerima notifikasi Android. Buat macro baru dengan trigger **Notification Received** dan pilih aplikasi DANA Bisnis yang terpasang.
2. Buat satu macro untuk setiap package yang benar-benar digunakan perangkat bila diperlukan. Package yang diterima server hanya `id.dana.merchant` dan `id.dana`.
3. Tambahkan kondisi agar macro hanya meneruskan notifikasi aplikasi tersebut. Filter kata-kata masuk/keluar dan nominal tetap dilakukan server; macro tidak boleh mengirim notifikasi aplikasi lain.
4. Tambahkan action **HTTP Request**:
   - Method: `POST`
   - URL: `https://<domain-aplikasi>/api/webhooks/dana-mobile`
   - Header `Content-Type`: `application/json`
   - Header `X-Webhook-Secret`: secret dari `.env`
   - Header `X-Device-ID`: ID perangkat yang tidak memuat nama atau data pribadi, misalnya `dana-device-01`
   - Body type: JSON. Isi `package_name` dengan package literal sesuai macro, lalu masukkan **Notification Title** dan **Notification Text** melalui pemilih Magic Text ke field `title` dan `message`.
5. Gunakan builder/field JSON MacroDroid agar teks notifikasi yang berisi tanda kutip atau baris baru di-escape sebagai JSON. Jangan merangkai JSON mentah dengan menyisipkan teks notifikasi ke dalam string; payload yang tidak valid akan ditolak.
6. Aktifkan macro dan lakukan tes di bawah. Respons `candidate_for_review` hanya berarti nominal cocok dengan invoice aktif dan menunggu pemeriksaan admin.

## MacroDroid: heartbeat listener

1. Buat macro kedua dengan trigger **Regular Interval** setiap 5 menit.
2. Tambahkan **HTTP Request** dengan method `POST` ke `https://<domain-aplikasi>/api/webhooks/dana-mobile/heartbeat`.
3. Kirim header `X-Webhook-Secret` dan `X-Device-ID` yang sama. Body JSON `{}` dapat digunakan.
4. Respons `alive` memperbarui timestamp server. Bila tidak ada heartbeat selama lebih dari 10 menit, checkout membuka jalur bukti manual.
5. Setelah memverifikasi operasi di foreground, izinkan MacroDroid berjalan di latar:
   - Android Settings > Apps > MacroDroid > Battery: pilih **Unrestricted** atau **Don’t optimize**.
   - Izinkan background data dan notifikasi untuk MacroDroid serta DANA Bisnis.
   - Kecualikan keduanya dari battery saver/Doze bila perangkat menyediakan pengaturan vendor.
   - Jangan menonaktifkan layar kunci atau menampilkan konten notifikasi ke layar publik hanya demi listener.
   - Uji ulang setelah reboot, pembaruan aplikasi, pergantian jaringan, dan pembatasan baterai vendor. Heartbeat menandai konektivitas macro, bukan menjamin setiap notifikasi berhasil diteruskan.

## Rate limit, storage, dan status operasional

- Endpoint membatasi webhook hingga 120 request per menit per IP sumber dan heartbeat 20 request per menit per IP. Jika melewati batas, server merespons `429`; kurangi interval/action duplikat dan tunggu jendela berikutnya. Permintaan valid beruntun tetap ditoleransi dalam batas tersebut.
- Pada production, konfigurasi cache Redis bersama wajib untuk throttle lintas worker/replica. Jika handler Redis tidak aktif atau store gagal, webhook merespons `503` (fail-closed), bukan diam-diam pindah ke cache lokal. Heartbeat terakhir disimpan di PostgreSQL, sehingga tetap terbaca setelah restart aplikasi dan dari worker lain.
- File QRIS dan bukti manual harus berada di volume privat persisten di luar `public/`. Container menyimpan file di `/var/www/html/writable/uploads/`; satu replica memerlukan volume terpasang, sedangkan banyak replica harus berbagi storage yang sama. Jangan menyalin bukti ke public bucket.
- Jika perangkat offline, upload bukti manual tetap dapat digunakan. Status listener online hanya mengonfirmasi heartbeat MacroDroid, bukan bahwa notifikasi DANA tidak terlewat.
- Nilai transaksi yang cocok hanya membuat `reported`. Pembayaran terlambat atau nominal salah dicatat `UNMATCHED`; penautan admin menjadikannya kandidat untuk diperiksa, bukan pembayaran yang disetujui. Admin tetap harus melihat mutasi DANA Bisnis dan mengonfirmasi secara manual.

## Prosedur pemulihan

1. **HP/MacroDroid offline:** cek izin Notification Access, konektivitas, battery optimization/Doze, dan respons heartbeat. Biarkan pengguna mengunggah bukti manual; jangan meminta mereka mengirim kredensial atau screenshot lewat chat.
2. **Secret dicurigai bocor:** buat secret baru minimal 32 karakter di secret manager, perbarui `.env`/deployment, kemudian ubah header MacroDroid. Karena rotasi dapat membuat request lama gagal, jangan membuka pembayaran otomatis; tinjau log `INVALID_AUTH` tanpa menyimpan/menampilkan header secret.
3. **Format notifikasi berubah:** nonaktifkan trigger/action forwarding sementara, pertahankan verifikasi manual, simpan satu contoh yang sudah disamarkan melalui prosedur internal, lalu ubah parser hanya setelah ada kasus uji masuk/keluar dan promosi. Jangan menurunkan filter arah untuk “membuatnya lolos”.
4. **Redis tidak tersedia:** pulihkan koneksi/store bersama dan periksa konfigurasi handler; endpoint mengembalikan `503` sampai throttling shared kembali berjalan. Jangan mengganti handler production dengan cache file lokal saat insiden.
5. **DB/migrasi bermasalah:** hentikan forwarding dan deployment berikutnya, pertahankan fallback manual yang tetap dapat digunakan bila database normal, ambil snapshot diagnostik tanpa secret, lalu ikuti restore/forward-fix yang disetujui. Jangan menjalankan `down` migration terhadap production sebagai eksperimen.

## Pengujian lokal dengan PowerShell

Gunakan HTTPS pada staging yang diizinkan. Buat invoice aktif dan masukkan angka nominal penuh yang tampil di checkout ketika diminta. Jangan gunakan QRIS/transaksi nyata untuk tes tanpa persetujuan pemilik akun.

```powershell
$baseUrl = 'https://staging.example.test'
$env:DANA_MOBILE_WEBHOOK_SECRET = Read-Host 'Masukkan secret staging'
$headers = @{
    'X-Webhook-Secret' = $env:DANA_MOBILE_WEBHOOK_SECRET
    'X-Device-ID' = 'local-test-device'
}
$amount = Read-Host 'Masukkan nominal invoice aktif tanpa pemisah'
if ($amount -notmatch '^\d+$') { throw 'Nominal harus berupa angka.' }
$payloadObject = [ordered]@{
    package_name = 'id.dana.merchant'
    title = 'Pembayaran QRIS'
    message = "Pembayaran QRIS diterima Rp $amount"
}
$payload = $payloadObject | ConvertTo-Json -Compress
```

### 1. Notifikasi masuk dengan nominal invoice aktif

```powershell
curl.exe --silent --show-error -i -X POST "$baseUrl/api/webhooks/dana-mobile" `
  -H "X-Webhook-Secret: $env:DANA_MOBILE_WEBHOOK_SECRET" `
  -H 'X-Device-ID: local-test-device' `
  -H 'Content-Type: application/json' `
  --data-binary "$payload"
```

Harapan: HTTP `200`, JSON `{"status":"candidate_for_review",...}`. Invoice menjadi `reported`; `hasPaid()` tetap `false` sampai admin menyetujui.

### 2. Kirim ulang payload identik

Jalankan kembali perintah pertama tanpa mengubah `$payload`.

Harapan: HTTP `200`, JSON `{"status":"duplicate"}`; log delivery ditandai `DUPLICATE`, invoice tidak diproses kedua kali.

### 3. Notifikasi transfer keluar atau promosi

```powershell
$outgoing = [ordered]@{
    package_name = 'id.dana'
    title = 'Transfer berhasil'
    message = 'Berhasil dikirim ke tujuan Rp 15.142'
} | ConvertTo-Json -Compress
curl.exe --silent --show-error -i -X POST "$baseUrl/api/webhooks/dana-mobile" `
  -H "X-Webhook-Secret: $env:DANA_MOBILE_WEBHOOK_SECRET" `
  -H 'Content-Type: application/json' `
  --data-binary "$outgoing"
```

Harapan: HTTP `200`, status `ignored_intent`; tidak ada invoice yang berubah.

### 4. Nominal salah atau transfer tanpa kode unik

```powershell
$wrongAmount = [ordered]@{
    package_name = 'id.dana.merchant'
    title = 'Pembayaran QRIS diterima'
    message = 'Uang masuk Rp 15.000'
} | ConvertTo-Json -Compress
curl.exe --silent --show-error -i -X POST "$baseUrl/api/webhooks/dana-mobile" `
  -H "X-Webhook-Secret: $env:DANA_MOBILE_WEBHOOK_SECRET" `
  -H 'Content-Type: application/json' `
  --data-binary "$wrongAmount"
```

Harapan bila tidak ada invoice aktif bernominal bulat tersebut: HTTP `200`, status `unmatched`, dan satu log tersedia untuk admin rekonsiliasi.

### 5. Secret tidak valid

```powershell
curl.exe --silent --show-error -i -X POST "$baseUrl/api/webhooks/dana-mobile" `
  -H 'X-Webhook-Secret: secret-yang-salah' `
  -H 'Content-Type: application/json' `
  --data-binary "$payload"
```

Harapan: HTTP `401`, status `unauthorized`. Isi payload yang tidak terautentikasi tidak disimpan sebagai teks notifikasi.

### 6. Heartbeat

```powershell
$heartbeat = '{}' 
curl.exe --silent --show-error -i -X POST "$baseUrl/api/webhooks/dana-mobile/heartbeat" `
  -H "X-Webhook-Secret: $env:DANA_MOBILE_WEBHOOK_SECRET" `
  -H 'X-Device-ID: local-test-device' `
  -H 'Content-Type: application/json' `
  --data-binary "$heartbeat"
```

Harapan: HTTP `200`, status `alive`. Uji juga secret salah (harapan `401`) dan tanpa konfigurasi secret (harapan `503`).

Gunakan URL HTTPS staging langsung tanpa opsi `curl --location`/`-L`. Periksa status HTTP yang pertama; `301`/`302` berarti konfigurasi URL/proxy belum benar dan harus diperbaiki sebelum memasang URL itu di MacroDroid. Jangan menonaktifkan verifikasi sertifikat TLS. Throttle per IP berlaku; bila test mendapat `429`, tunggu satu menit sebelum mengulang.

## Pemeriksaan admin dan batas verifikasi

- Kandidat berstatus `reported` muncul di dashboard pembayaran beserta teks notifikasi. Admin harus membuka aplikasi DANA Bisnis dan memeriksa transaksi yang benar sebelum mencentang konfirmasi dan menyetujui.
- `UNMATCHED` dapat ditautkan ke invoice yang dipilih, tetapi penautan hanya mengubahnya menjadi kandidat. Admin tetap harus melakukan pemeriksaan terpisah.
- `MATCHED`, `DUPLICATE`, `UNMATCHED`, `IGNORED_*`, `INVALID_AUTH`, dan `INVALID_PAYLOAD` merupakan status audit/log, bukan status pelunasan.
- Pastikan bukti manual terlihat dari halaman admin privat dan hanya dapat diakses melalui route admin yang terautentikasi; data upload harus berada di luar document root.
- Setelah kandidat staging diterima, coba unduh CV sebelum approval (harus tetap ditolak), lalu jalankan approval admin dengan verifikasi transaksi aktual dan pastikan baru setelahnya `hasPaid()` membuka unduhan.
- Pengujian SQLite tidak membuktikan concurrency PostgreSQL/Supavisor, kompatibilitas MacroDroid pada semua vendor Android, keaslian notifikasi, atau operasi production. Validasi tersebut tetap perlu dilakukan di staging yang disetujui.
