# TTE Ticketing 1.6.0 — pemasangan dan konfigurasi

Tanggal paket: 4 Desember 2026. Baseline: `4068155f989224827584c79aa71d525c3f3b430c` (main, VERSION 1.5.3). Paket ini menaikkan VERSION menjadi 1.6.0; tidak otomatis memublikasikan rilis GitHub atau mengubah production.

## Isi perubahan

- Tanda terima otomatis kepada pemohon: WhatsApp melalui Fonnte dan email melalui SMTP existing. Pesan memuat nomor tiket dan tautan tracking.
- Notifikasi awal dicatat bersama transaksi tiket, baru dimasukkan ke antrean setelah commit. Kegagalan antrean tidak membatalkan tiket; scheduler memulihkannya. Tidak mengirim massal ke tiket lama atau data simulasi.
- Halaman publik `/tracking`: nomor tiket + salah satu email/NIP/NIK yang cocok. NIP/NIK memakai fingerprint identitas direktori; NIP bebas pada tiket lama tidak dijadikan bukti identitas. Untuk tiket lama gunakan email. Email terkini atau email direktori saat pengajuan diterima.
- Tampilan verifikator dibagi menjadi Pemeriksaan AMS, Tindak lanjut, Notifikasi, dan Riwayat. Grid AMS dua kolom di desktop; identitas tetap di atas pada mobile. Tersedia “Semua” dan fallback tanpa JavaScript.
- Field NIP tambahan di data permohonan dihapus. Input pencarian NIK/NIP tetap ada; NIP disimpan dari direktori. Syarat dan ketentuan mempunyai area scroll, checkbox persetujuan di luar area scroll.
- Role `leader` (Pimpinan): dashboard dan profil saja, termasuk ganti password. Pembatasan berlaku di backend, bukan hanya menyembunyikan menu.

**Batas fitur otomatis:** tanda terima saat tiket baru berhasil tercatat. Pesan tindak lanjut hasil AMS, OTP/aktivasi, reset, selesai + survei tetap memakai alur existing dan konfirmasi petugas. Patch tidak mengotomatisasi tindakan di AMS BSrE.

## 1. Periksa dan pasang patch

Jalankan dari root repository pada checkout yang sudah memuat baseline tersebut. Gunakan Python 3.9+ dan PHP/Composer sesuai aplikasi. Semua file sasaran diperiksa sebelum perubahan; file lokal yang berbeda ditolak agar tidak tertimpa.

```bash
cd /lokasi/TTE-Ticketing
python3 /lokasi/tte_ticketing_v1_6_0_patch.py --check
```

Jika hasil pemeriksaan cocok, buat backup database melalui prosedur yang biasa dipakai. Jangan mengganti `APP_KEY`. Pastikan supervisor/worker tetap memakai lokasi aplikasi yang sama.

```bash
php artisan down
python3 /lokasi/tte_ticketing_v1_6_0_patch.py --apply
php artisan optimize:clear
php artisan migrate --force
php artisan view:cache
```

Installer menyimpan backup file yang diubah dan manifest di direktori `.tte-patch-backups` pada root repo. File itu lokal, bukan untuk Git. Installer tidak menulis `.env`, tidak menghapus data, tidak menjalankan migrasi otomatis, dan tidak mengirim pesan. Jika instalasi gagal di tengah penulisan, file dikembalikan. Instalasi ulang identik aman. Tidak perlu `migrate:fresh`, `db:wipe`, `key:generate`, atau seeding akun produksi.

Jika `--check` menolak file karena repo sudah berubah, jangan paksa overwrite. Sesuaikan perubahan terhadap baseline baru atau terapkan diff secara manual setelah review.

## 2. Sambungkan WhatsApp ke Fonnte

1. Masuk dashboard Fonnte menggunakan akun pengelola.
2. Buka menu **Device**, tambahkan perangkat pengirim dan nomor WhatsApp layanan.
3. Pilih **Connect**, lalu scan QR dari WhatsApp pengirim → Perangkat tertaut. Pastikan status perangkat tersambung dan paket/kuota mendukung pengiriman API.
4. Salin **token perangkat (device token)**. Bukan account token. Token dikirim sebagai header `Authorization` tanpa awalan `Bearer`.
5. Simpan token hanya di `.env` server. Jangan tempel ke Blade, JavaScript, README, atau Git.

Tambahkan/ubah variabel berikut di `.env`:

```dotenv
APP_URL=https://tte-ticket.my.id
QUEUE_CONNECTION=database
TTE_APPLICANT_WA_ENABLED=true
FONNTE_TOKEN="TOKEN_PERANGKAT_DARI_FONNTE"
TTE_APPLICANT_EMAIL_ENABLED=true
TTE_APPLICANT_MAILER=smtp
MAIL_TIMEOUT=20
```

Ganti contoh token dengan token perangkat asli. `APP_URL` harus URL HTTPS aplikasi yang benar karena dipakai dalam pesan. Patch memanggil endpoint tetap `https://api.fonnte.com/send`, menggunakan nomor `628...`, `countryCode=62`, dan hanya mengirim saat perangkat tersambung (`connectOnly`). Pengiriman dibatasi timeout 20 detik tanpa retry HTTP otomatis.

**SMTP subang.go.id:** pertahankan `MAIL_HOST`, `MAIL_PORT`, `MAIL_SCHEME`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, dan `MAIL_FROM_NAME` yang sudah berhasil digunakan aplikasi. Jangan menebak host atau port baru. `TTE_APPLICANT_MAILER=smtp` menunjuk mailer SMTP existing; konfigurasi log/array ditolak oleh pengirim tanda terima. Inbox operasional `TTE_NEW_TICKET_INBOX_EMAIL` tetap terpisah.

Pastikan server dapat mengakses HTTPS Fonnte dan host/port SMTP existing. Jangan mematikan verifikasi TLS.

## 3. Aktifkan worker dan scheduler

Worker harus memproses antrean **notifications** selain antrean default. Tanpa worker, pesan tetap tersimpan tetapi belum dikirim. `QUEUE_CONNECTION=sync` tidak disarankan karena akan menahan respons formulir saat transport lambat.

Contoh Supervisor (sesuaikan path aplikasi, PHP, user layanan, dan log):

```ini
[program:tte-worker]
process_name=%(program_name)s_%(process_num)02d
command=/usr/bin/php /var/www/TTE-Ticketing/artisan queue:work database --queue=notifications,default --sleep=3 --tries=1 --timeout=60 --max-time=3600
directory=/var/www/TTE-Ticketing
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/var/www/TTE-Ticketing/storage/logs/worker.log
stopwaitsecs=90
```

`retry_after` koneksi database harus lebih besar dari timeout worker 60 detik (default aplikasi 90 detik). Pertahankan `--tries=1` untuk job ini agar timeout tidak memicu pengiriman ulang yang berpotensi ganda. Jika sudah ada worker, perbarui konfigurasi worker tersebut, jangan membuat proses duplikat tanpa kebutuhan.

Cron scheduler (sekali per menit; pakai user aplikasi):

```cron
* * * * * cd /var/www/TTE-Ticketing && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
```

Setelah `.env` dan proses siap:

```bash
php artisan config:cache
php artisan queue:restart
php artisan schedule:list
php artisan up
```

Jika memakai Supervisor dan mengubah file konfigurasinya, jalankan `sudo supervisorctl reread`, `sudo supervisorctl update`, lalu periksa `sudo supervisorctl status`. Nama/path konfigurasi menyesuaikan server. Scheduler baru menjalankan `tte:dispatch-applicant-notifications` setiap menit. Antrean yang belum tersalurkan dipulihkan setelah maksimal sekitar lima menit; status pengiriman yang terputus ditandai perlu pemeriksaan.

## 4. Uji koneksi dengan penerima milik pengelola

Pemeriksaan konfigurasi tanpa mengirim pesan:

```bash
php artisan tte:notification-test whatsapp
php artisan tte:notification-test email
```

Perintah di atas hanya mengecek ketersediaan konfigurasi, bukan konektivitas/kuota. Untuk benar-benar mengirim **satu pesan uji**, isi nomor/email pengelola dan tambahkan `--send`:

```bash
php artisan tte:notification-test whatsapp --to=6281234567890 --send
php artisan tte:notification-test email --to=pengelola@subang.go.id --send
```

Nomor/email di atas adalah contoh; ganti dengan penerima uji yang benar. Perintah tes dapat mengirim meskipun toggle notifikasi otomatis dimatikan, karena `--send` merupakan instruksi pengiriman eksplisit. Tes tidak membuat tiket atau mengirim ke seluruh pemohon.

Lanjutkan uji end-to-end satu permohonan sah: tiket tercatat → dua notifikasi di antrean → worker mengirim → penerima membuka tautan → tetap wajib mengisi identitas yang cocok. Periksa juga saat perangkat Fonnte terputus dan saat identitas tracking salah.

## 5. Membuat akun pimpinan

```bash
php artisan tte:create-leader
```

Isi nama, email unik, password, dan konfirmasi melalui prompt. Password minimal 12 karakter, huruf besar/kecil dan angka; input password disembunyikan. Akun existing tidak otomatis dipromosikan. Login tetap melalui halaman login dan CAPTCHA existing. Role tidak dapat diubah dari profil.

Pimpinan hanya dapat mengakses:

- `/pimpinan/dashboard` (redirect dari `/dashboard` setelah login).
- `/profile`, perubahan nama/email/inisial/password sendiri, dan logout.

Menu antrean, verifikasi AMS, formulir permohonan, data pemohon, ekspor, manajemen petugas, dan pengaturan admin tidak tersedia untuk pimpinan, termasuk melalui URL langsung.

## 6. Membaca dashboard pimpinan

| Statistik | Definisi |
| --- | --- |
| Harian | Tanggal terpilih, 00.00 sampai sebelum 00.00 hari berikutnya, WIB |
| Mingguan | Senin–Minggu yang memuat tanggal acuan, WIB |
| Bulanan / tahunan | Bulan/tahun kalender terpilih, WIB |
| Custom | Tanggal mulai sampai tanggal akhir inklusif, maksimal 366 hari |
| Tiket masuk, status, komposisi layanan, tren | Tiket dibuat dalam periode; status menunjukkan kondisi terkini |
| Diselesaikan pada periode | Status Done dan `completed_at` dalam periode, termasuk tiket dari periode sebelumnya |
| Beban aktif saat ini | Seluruh Open/In Progress saat dashboard dibuka, tidak terbatas tanggal masuk |
| Penugasan per verifikator | Klaim terakhir dalam periode dan pemegang tiket terakhir |
| Selesai per verifikator | Penyelesaian dalam periode, diatribusikan ke pemegang terakhir |
| Pengajuan ulang | Tindakan pengembalian dalam periode, diatribusikan ke pelaku tindakan; hitung tiket unik |
| Rata-rata penanganan | Jam kalender dari klaim terakhir sampai selesai, hanya timestamp valid |

Data simulasi dikecualikan. Verifikator nonaktif tetap muncul untuk histori. Durasi mencakup malam, akhir pekan, dan menunggu pemohon, sehingga bukan SLA atau jam kerja efektif. Pengalihan tiket tidak merekonstruksi kontribusi setiap petugas sebelumnya. Jangan membagi total selesai dengan tiket masuk periode yang sama sebagai persentase keberhasilan: kedua angka dapat berasal dari kelompok tiket berbeda.

## 7. Status notifikasi dan penanganan kegagalan

| Status layar | Arti / tindakan |
| --- | --- |
| Menunggu antrean | Menunggu worker; cek antrean notifications dan scheduler |
| Sedang dikirim | Worker sedang menghubungi transport |
| Diterima Fonnte | Fonnte menerima permintaan; dapat masih antre, bukan bukti pesan sudah sampai |
| Diterima SMTP | SMTP menerima email, bukan jaminan masuk inbox; cek spam/bounce |
| Gagal — dapat dicoba ulang | Kegagalan definitif; perbaiki konfigurasi, lalu klik Coba lagi |
| Perlu cek penyedia | Hasil ambigu/timeout/worker terputus; cek laporan Fonnte/log SMTP sebelum pengiriman manual |
| Belum diaktifkan | Kanal dinonaktifkan; pengaktifan tidak otomatis mengirim semua histori |

Detail tiket → **Notifikasi** menampilkan tanda terima otomatis. Coba lagi hanya untuk status gagal/belum diaktifkan, maksimal lima percobaan, dan harus oleh verifikator pemegang tiket atau admin melalui endpoint yang berotorisasi. Status diterima penyedia/ambigu tidak dapat diulang otomatis. Konfirmasi WhatsApp existing tidak dipalsukan oleh status API. Tidak ada klaim delivered/read tanpa webhook delivery yang terverifikasi.

Duplikasi dicegah melalui unique event+channel per tiket dan transisi status atomik. Sistem sengaja tidak mengulang pengiriman ambigu: exactly-once lintas API dan database tidak dapat dijamin saat jaringan terputus setelah penyedia menerima pesan. Log aplikasi tidak menyimpan token, respons mentah penyedia, atau identitas penerima; recipient/payload outbox dienkripsi dengan APP_KEY existing.

Tracking tidak memuat NIK/NIP/email dalam URL, tidak menampilkan data pribadi lengkap atau catatan internal, menggunakan respons no-store dan pembatasan 10 percobaan/menit serta 120/hari per IP. Ini pemeriksaan kecocokan data, bukan OTP atau pembuktian kepemilikan email. Pengguna kantor yang berbagi IP juga berbagi batas tersebut.

## Validasi dan rollback

Paket lulus 330 tes (2.735 assertions) dengan database SQLite terisolasi, Mail/HTTP/Queue fake, kompilasi Blade, serta 13 pemeriksaan DOM untuk filter/tab/formulir. Pemeriksaan screenshot desktop/mobile belum dapat diselesaikan karena browser tidak menjangkau server preview lokal. Fonnte/SMTP production belum dikirim dari lingkungan pembuatan patch; lakukan tes pengelola pada langkah 4. Suite tes memaksa kedua kanal otomatis nonaktif sehingga konfigurasi production tidak dipakai untuk pengiriman tes.

```bash
php artisan config:clear
php artisan test --compact
php artisan view:cache
php artisan config:cache
```

Jika harus rollback, hentikan worker/scheduler terkait, matikan kedua toggle notifikasi, masuk maintenance, pulihkan kode dari backup installer (lihat manifest) atau checkout revisi sebelum patch. **Pertahankan tabel outbox dan APP_KEY**, jangan otomatis migrate:rollback/drop tabel karena riwayat pengiriman akan hilang. Akun role leader tetap ada tetapi versi lama tidak menyediakan dashboardnya; nonaktifkan akses akun tersebut sementara sesuai prosedur admin. Bersihkan cache, restart worker, dan buka aplikasi setelah pemeriksaan.

Referensi resmi: [Fonnte Send Message](https://docs.fonnte.com/api-send-message/), [Device](https://docs.fonnte.com/device/), [Token/API Key](https://docs.fonnte.com/token-api-key/), [Laravel Queues](https://laravel.com/docs/13.x/queues).
