# Error Handling & Observability — v1.9.0

Error exception HTML Laravel memakai satu tampilan responsive sesuai preview.
Status HTTP dan header protokol seperti Allow, Retry-After dan WWW-Authenticate
dipertahankan. JSON mempertahankan pesan/field validasi asli dan menambah
error_code serta request_id. Respons validasi HTML tetap redirect; pencarian
tracking 422 dan survei 429 tetap menggunakan UI kontekstual yang sudah ada.
Tracking 429 HTML memperoleh tampilan global; API/JSON dan kode direktori
503 tetap kompatibel. Login web guest tetap redirect ke login.

ID dibuat oleh server untuk setiap request dan tersedia pada X-Request-ID.
Respons error membawa X-Error-Code. Kode mengacu pada kategori error dan route,
bukan identitas pengguna. Tombol navigasi tidak mengirim ulang POST. Untuk
diagnosis, salin kode dan UUID dari halaman error atau header response.

## Log

File terpisah storage/logs/tte-errors-YYYY-MM-DD.log menggunakan JSON
Monolog harian dengan retensi maksimum 14 file harian. Event penting
401/403/409/419/429 dan 5xx dicatat; 404/422 tidak dicatat ke channel ini
untuk mengurangi noise. Field context: error_code, http_status, request_id,
route (nama route statis), method. Tidak mencatat body, URL, query string,
IP, header, password, OTP, NIK, signature, pesan exception atau stack trace
di channel diagnostik ini. Log exception Laravel bawaan tetap mengikuti
konfigurasi yang ada; lindungi akses log dan pastikan APP_DEBUG=false
di production. Log diagnostik baru dinonaktifkan pada PHPUnit/testing.
Pantau volume log, izin storage, dan rotasi sesuai kebijakan instansi.
Integrasi Wazuh memerlukan konfigurasi agent dan alerting terpisah; belum
diterapkan otomatis. Contoh pengumpulan pada host dengan path aktual:

```xml
<localfile>
  <location>/var/www/TTE-Ticketing/storage/logs/tte-errors-*.log</location>
  <log_format>json</log_format>
</localfile>
```

## NGINX 502/504

Laravel menangani 502/504 hanya bila respons berasal dari aplikasi.
Saat PHP-FPM/downstream tidak dapat dijangkau, konfigurasi NGINX terpisah
diperlukan untuk halaman statis. File public/errors/502.html dan 504.html
disediakan: contoh, masukkan dalam server block yang sesuai secara manual:

```nginx
error_page 502 /errors/502.html;
error_page 504 /errors/504.html;
location = /errors/502.html { internal; }
location = /errors/504.html { internal; }
```

Pastikan root menunjuk public/ aplikasi. Jangan aktifkan intercept semua
error aplikasi atau ubah status dengan =200. Validasi konfigurasi dengan
nginx -t dan uji di staging sebelum reload. Error statis proxy tidak dapat
memperoleh UUID Laravel; referensi didapat dari log reverse proxy.
Tidak ada perubahan konfigurasi server otomatis.

## Verifikasi lokal

```sh
php artisan optimize:clear
php artisan view:cache
php artisan test --filter=CentralErrorHandlingTest
php artisan test
```

Gunakan database testing terisolasi. Uji kedua tema, desktop/mobile,
copy referensi, 404, 403, 419, 429, error 500 dan maintenance 503 pada
environment staging; jangan memicu outage/error 500 di production.
