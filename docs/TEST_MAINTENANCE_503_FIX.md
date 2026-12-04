# Hotfix tes HTTP 503 — TTE Ticketing v1.6.0

## Penyebab

Log menunjukkan 264 tes gagal dan 66 lolos, dengan banyak respons HTTP 503. Pola ini direproduksi dengan menjalankan `php artisan down` sebelum suite tes v1.6.0. TestCase sudah mengisolasi database, session, antrean dan mail, tetapi belum mengisolasi driver maintenance. Akibatnya request dalam tes ikut membaca status maintenance aplikasi.

## Perbaikan

Hanya lingkungan tes yang menggunakan driver maintenance `cache` dengan store `array` di memori. Middleware maintenance tetap aktif sehingga masih dapat diuji, bersama middleware autentikasi, otorisasi, signed URL, dan rate limit. Patch tidak menjalankan `artisan up`, tidak menghapus `storage/framework/down`, tidak mengubah `.env`, tidak menyentuh database, serta tidak menonaktifkan maintenance produksi.

File yang dipasang:

- `tests/TestCase.php`: isolasi konfigurasi maintenance sebelum bootstrap dan penguncian konfigurasi efektif.
- `tests/Feature/Infrastructure/MaintenanceIsolationTest.php`: dua regression test.
- Dokumen ini.

Versi aplikasi tetap 1.6.0 karena perbaikan hanya pada lingkungan tes. Identitas paket: `v1.6.0-test503-r1`.

## Cara memasang

Jalankan dari root repo yang sudah terpasang patch v1.6.0:

```bash
python3 ~/Downloads/tte_ticketing_test_503_hotfix.py --check
python3 ~/Downloads/tte_ticketing_test_503_hotfix.py --apply
php artisan config:clear
php artisan test --compact
```

Installer mengecek file sebelum menulis, melakukan PHP lint, membuat backup, dan menolak baseline yang tidak cocok. Tidak perlu migrasi atau seed. Tidak perlu membuka maintenance untuk menjalankan tes setelah hotfix ini dipasang. Pada production, jangan membiarkan konfigurasi tanpa cache setelah pemeriksaan: buat kembali dengan `php artisan config:cache` setelah seluruh tes selesai. Aplikasi tetap dalam maintenance sampai pengelola menyelesaikan deployment dan menjalankan `php artisan up` sesuai prosedur.

Jika ini hanya lingkungan development dan maintenance sudah tidak diperlukan, alternatif cepat tanpa memasang hotfix adalah `php artisan up`, `php artisan config:clear`, lalu `php artisan test --compact`. Jangan memakai alternatif tersebut pada deployment yang belum selesai.

## Bukti pengujian

- Sebelum hotfix, saat maintenance aktif: 264 gagal/error, 66 lolos; 859 assertions — sesuai log yang dilaporkan.
- Sesudah hotfix, maintenance tetap aktif: 332 tes lolos, 2.744 assertions.
- Hash file maintenance sebelum dan sesudah tes identik: status maintenance aplikasi tidak diubah.
- Regression test membuktikan flag maintenance berbasis file tidak memblokir request tes, serta middleware tetap menghasilkan 503 ketika driver maintenance khusus tes diaktifkan.
