# TTE-Ticketing

**Sistem Manajemen Layanan Tanda Tangan Elektronik (TTE) dan Sertifikat Elektronik (SE)** untuk mendukung pelayanan di lingkungan Pemerintah Kabupaten Subang.

Aplikasi **Laravel 13** ini menyediakan formulir permohonan tanpa login, direktori email dinas dari Google Sheets, antrean **self-claim**, pemeriksaan manual AMS BSrE, komunikasi WhatsApp Web (desktop) / aplikasi WhatsApp native (mobile), email pemberitahuan ke inbox operasional, tanda terima otomatis WhatsApp Fonnte + SMTP untuk pemohon, tracking publik, dashboard pimpinan, laporan, dan survei kepuasan layanan. Tampilan admin/verifikator menggunakan panel **Tindakan Berikutnya**, Monitoring & Audit Center *read-only*, serta footer copyright dan versi aplikasi yang konsisten.

> Dokumentasi disiapkan untuk **v1.12.4 — 11 Desember 2026 (Leader Password Management)**. Status deployment dan kelulusan UAT perlu diverifikasi sebelum rilis production.
>
> **Perhatian production:** pencarian NIK/NIP pada versi ini **tidak menggunakan OTP/verifikasi email** dan masih dapat menampilkan profil pegawai berdasarkan NIK/NIP yang cocok. Rate limit telah tersedia, tetapi **bukan pembuktian kepemilikan identitas**. Sebelum akses dibuka luas, pastikan pengelola layanan menerima risikonya dan menerapkan pembatasan jaringan/WAF/anti-enumerasi yang memadai.

## Panduan layanan publik (Unreleased)

- `/panduan/penerbitan` — aktivasi akun dan penerbitan, dengan anchor `#penerbitan-sertifikat` untuk tahap set passphrase.
- `/panduan/reset-passphrase` — reset passphrase.
- `/panduan/pembaruan` — pembaruan Sertifikat Elektronik.
- `/panduan/verifikasi-whatsapp` — verifikasi nomor dari pesan resmi BSrE.

Tautan disisipkan otomatis pada pesan WhatsApp baru (manual maupun Fonnte), sesuai event, kondisi AMS, dan rekomendasi layanan. Tidak perlu reseed preset atau mengirim ulang pesan yang sudah diterima. URL memakai `APP_URL` dan tidak memuat identitas pemohon; username ditampilkan sebagai instruksi memakai email dinas sendiri, bukan data tiket pada halaman publik. Notifikasi selesai tetap memiliki survei, dengan panduan lanjutan jika pendaftaran baru diproses atau auto-close tanpa hasil terkonfirmasi; auto-close reset/pembaruan menyertakan referensi jika masih diperlukan. Tautan penerbitan ulang hanyalah referensi set passphrase setelah petugas memberikan arahan, bukan panduan penerbitan ulang lengkap.

<!-- TTE_RELEASE_1_12_4 -->
## Baru pada v1.12.4 — Leader Password Management

- Admin dapat mengganti password pimpinan secara opsional melalui Edit Profil, dengan konfirmasi dan kebijakan password yang sama seperti pembuatan akun.
- Password di-hash; remember token dan token reset lama dibatalkan, sesi database akun dihapus apabila driver database digunakan. Audit log mencatat perubahan tanpa menyimpan password.

<!-- TTE_RELEASE_1_12_3 -->
## Baru pada v1.12.3 — Leader Profile Management

- Admin dapat memperbarui nama, email, dan inisial akun pimpinan melalui modal Edit Profil.
- Validasi email unik, perlindungan akses, rate limit, audit log, dan invalidasi token reset saat email berubah. Password dan role tidak diubah.

<!-- TTE_RELEASE_1_12_2 -->
## Baru pada v1.12.2 — Automatic Table Pagination

- Pilihan jumlah baris tabel memuat data otomatis tanpa tombol Terapkan; filter dipertahankan dan halaman kembali ke awal.
- Kontrol jumlah baris yang tersedia pada Rincian Tiket Masuk memakai mekanisme auto-submit GET yang dapat digunakan ulang. Ekspor CSV dan tombol filter lain tidak berubah.

<!-- TTE_RELEASE_1_12_1 -->
## Baru pada v1.12.1 — Preset & Report Refinement

- Grup preset WhatsApp menjadi accordion eksklusif, tetap mendukung pencarian, kategori, pilihan preset dan draft.
- Form uji pengiriman preset tersimpan lebih rapi dengan padding, checkbox konfirmasi, dan peringatan nomor uji.
- Rincian Tiket Masuk memiliki pilihan 10/20/50/100 baris, indikator rentang data, dan pagination yang mempertahankan filter. Ekspor CSV tetap lengkap.
- Tidak ada perubahan API Fonnte, otorisasi, alur tiket, migration atau dependensi.

<!-- TTE_RELEASE_1_12_0 -->
## Baru pada v1.12.0 — Survey Export & Layout Refinement

- **Hasil Survei:** unduh CSV seluruh respons (bukan hanya halaman aktif), mencakup waktu WIB, tiket, jenis layanan, nama, empat penilaian, dan masukan. Ekspor khusus Admin, POST/CSRF, rate limit, audit log, serta proteksi formula spreadsheet.
- **Dashboard dan Statistik Layanan:** jarak antarkartu diseragamkan; tombol pengalihan tiket memiliki jarak yang cukup dari tabel verifikator.
- Card Pusat Pengaturan dihilangkan dari Statistik Layanan; fitur pengaturan tetap tersedia melalui menu sidebar.
- Tidak memerlukan migration atau dependensi baru.

<!-- TTE_RELEASE_1_11_0 -->
## Baru pada v1.11.0 — Admin Dashboard & Statistics

- **Dashboard Admin:** ringkasan tiket masuk/selesai hari ini, antrean aktif, grafik batang 7/30 hari kalender WIB, distribusi status, dan tiket yang melewati ambang perhatian.
- **Statistik Layanan:** analisis periode, hasil AMS, distribusi layanan/hasil aktual, dan kinerja verifikator. URL lama /admin tetap digunakan untuk statistik dan drill-down antrean.
- **Monitoring & Audit Center:** menjadi satu-satunya halaman kesehatan sistem; tab aktif pada light mode menggunakan teks putih dengan latar olive gelap.
- Grafik dibuat dari agregasi database, tanpa CDN/dependensi baru, migration, atau perubahan alur permohonan.

<!-- TTE_RELEASE_1_10_0 -->
## Baru pada v1.10.0 — Monitoring & Audit Center

- **Monitoring Sistem (Admin-only):** tujuh tab dalam satu workspace — Kesehatan Sistem, Error Log, Audit Log, Log Notifikasi, Log Sinkronisasi, Queue Monitoring, dan Security Events.
- **Error Log:** pencarian Request ID, kode/route, tanggal/status/level, snapshot statistik/tren, detail dan salin ID.
- **Audit & operasional:** metadata audit/tiket, outbox notifikasi, queue database/failed jobs; histori sinkronisasi dan login gagal dicatat secara terstruktur mulai rilis ini.
- **Keamanan:** read-only, tanpa raw stack trace atau payload, ekspor CSV dibatasi dan dicatat ke audit log, akses khusus Admin, retensi log 14 file harian dan batas baca.
- Tidak menambah migration, dependensi, atau mengubah alur tiket dan permohonan publik. Lihat [Monitoring & Audit Center](docs/monitoring.md).

<!-- TTE_RELEASE_1_9_0 -->
## Baru pada v1.9.0 — Friendly Error Handling & Observability

- **Error page terpusat:** 13 kategori HTTP (400/401/403/404/405/409/419/422/429/500/502/503/504), bahasa ramah, desain Warm Olive/Navy-Indigo, responsive, navigasi GET aman dan salin kode referensi.
- **Kode error & korelasi:** X-Request-ID dibuat server; X-Error-Code dan field JSON error_code/request_id pada respons error tanpa menghapus kontrak validasi. Pesan konflik tiket/AMS/notifikasi bersifat kontekstual.
- **Observability:** log JSON harian terpisah untuk error penting, 14 file retensi, tanpa payload atau identitas sensitif di channel diagnostik. Stack trace tetap mengikuti konfigurasi Laravel; production wajib APP_DEBUG=false.
- Respons tracking 422, survei 429, redirect validasi/form dan struktur direktori email tetap kompatibel; tidak mengubah tampilan formulir atau workflow AMS.
- Halaman proxy 502/504 statis tersedia untuk konfigurasi NGINX opsional; monitoring Wazuh dan konfigurasi server tidak diterapkan otomatis.
- Dokumentasi dan regression test: [Error Handling](docs/error-handling.md). Jalankan `php artisan optimize:clear`, `php artisan view:cache` dan `php artisan test` sebelum deployment.

<!-- TTE_RELEASE_1_8_0 -->
## Baru pada v1.8.0 — Warm Olive UI/UX & Viewport Update

- **Design system Asetra:** Warm Olive untuk light mode; navy/indigo untuk dark mode; sidebar terkelompok, breadcrumb, kartu KPI dan warna status semantik.
- **Viewport workspace:** header dan footer tidak ikut digulir; konten memiliki area scroll sendiri. Menu mobile bisa dibuka/tutup dan sidebar desktop dapat diperkecil. Sidebar dapat digulir secara independen jika menu panjang.
- **Kontras dan responsive:** teks serta label disesuaikan dengan warna permukaan, kontrol filter tidak melampaui container, informasi pemohon tampil sebelum workflow pada mobile. Tombol kembali ke atas menargetkan pane konten, bukan halaman browser.
- **Halaman publik:** formulir, tracking, survei dan pemulihan akun menggunakan header/footer tetap. Login mempertahankan desain split beridentitas instansi dan kebijakan dark mode/CAPTCHA.
- Tidak mengubah logika backend, skema data, notifikasi, role, format tiket atau mekanisme keamanan; tidak membutuhkan dependensi baru.
- **Verifikasi lokal:** jalankan `php artisan optimize:clear`, `php artisan view:cache` dan `php artisan test` pada database testing terisolasi. Uji desktop/mobile, tema, scroll, dialog, formulir, tanda tangan, CAPTCHA dan workflow tiket. Lihat [CHANGELOG](CHANGELOG.md).

<!-- TTE_RELEASE_1_7_0 -->
## Baru pada v1.7.0 — Notification & Service Automation Update

- **Notifikasi AMS via Fonnte:** hasil faktual AMS dapat langsung masuk outbox; Reset Passphrase, Pembaruan dan Pendaftaran memerlukan konfirmasi tindakan layanan. Tindakan resmi tetap dilakukan melalui AMS BSrE. Pengiriman ulang tautan dan Selesai + Survei mengikuti workflow yang berlaku; WhatsApp manual tetap menjadi fallback terkontrol.
- **Observabilitas notifikasi:** metadata ID pesan/request, respons awal provider, status HTTP, jumlah percobaan, dan waktu penerimaan; command pemeriksaan, diagnosis, recovery antrean dan uji pengiriman tersedia. `provider_accepted` bukan bukti pesan diterima pemohon.
- **Notification Management Center:** kategori, pencarian, editor preset, placeholder, live preview dengan data fiktif serta uji pengiriman preset tersimpan oleh admin dengan konfirmasi, rate limit dan audit log. Preset yang sudah dikustomisasi tetap dipertahankan.
- **Smart Auto-Close:** batas penanganan awal 24 jam, peringatan 4 jam sebelumnya, penutupan berdasarkan deadline tanpa syarat hasil AMS atau status notifikasi, scheduler setiap menit, monitoring serta filter metode penutupan. Nonaktif secara default; hanya tiket baru diambil atau dialihkan setelah pengaktifan yang memperoleh deadline. Tiket belum tuntas tetap Diproses. Tidak ada backfill otomatis.
- **Filtering permohonan:** Issued/Aktif diarahkan ke Reset Passphrase; Expired atau Revoke diarahkan ke Pembaruan. Tanggal berakhir SE ditampilkan pada warning; validasi ulang dilakukan di server. Status Revoke tetap membutuhkan pemeriksaan kebutuhan penerbitan ulang oleh petugas AMS.
- **Kualitas dan UX:** perbaikan tampilan akun/formulir, kompatibilitas formatting Blade/PHP dan assertion tema yang tidak bergantung pada whitespace.

**Checklist sebelum rilis production:** backup database dan penyimpanan privat; periksa migration pending, jalankan migrasi pada staging; pastikan queue worker `notifications,default` dan scheduler aktif; jalankan full regression test pada database pengujian terisolasi; uji Fonnte dengan nomor sendiri dan jalankan `php artisan tte:auto-close-tickets --dry-run` sebelum mengaktifkan auto-close. Lihat [operasional Fonnte](#operasional-notifikasi-fonnte-dan-queue), [Smart Auto-Close](#notification-management-center-dan-smart-auto-close-24-jam) dan [catatan perubahan](CHANGELOG.md).

## Fitur dasar v1.6.0

- **Pimpinan:** hanya dashboard pemantauan dan pengaturan profil. Statistik harian, mingguan, bulanan, tahunan/custom serta performa tiap verifikator. Admin dapat membuat akun melalui **Akun Pimpinan → Tambah Akun Pimpinan** (`/admin/pimpinan`); perintah `php artisan tte:create-leader` tetap tersedia.
- **Tanda terima pemohon:** nomor tiket + link tracking via Fonnte dan SMTP existing. Aktifkan kedua kanal melalui `.env`, jalankan queue worker `notifications,default` dan scheduler. Tindakan AMS tetap dilakukan manual di BSrE; notifikasi tindak lanjut dapat diantrekan otomatis melalui Fonnte dengan `TTE_AMS_WA_ENABLED=true`.
- **Tracking:** `/tracking`, dengan nomor tiket + email/NIP/NIK terverifikasi. Data pribadi lengkap dan catatan internal tidak ditampilkan.
- **Form/UI:** hapus field NIP tambahan, pertahankan NIP direktori, area scroll ketentuan, tab ruang kerja verifikator dan grid AMS yang lebih ringkas.

**Panduan lengkap:** [Pemasangan patch, Fonnte, SMTP, worker, akun pimpinan dan definisi statistik](docs/UPGRADE_1_6_0.md). Jalankan migrasi outbox sebelum mengaktifkan aplikasi. Tidak ada pengiriman massal ke tiket lama dan tidak ada perubahan otomatis pada `.env`.

### Pembaruan akun dan formulir — 4 Desember 2026

- Pemberitahuan akses email dinas memakai panel buka-tutup native dengan judul kuning **HARAP BACA TERLEBIH DAHULU**. Panel awalnya tertutup dan dapat dibuka melalui mouse, sentuhan, atau keyboard, termasuk tanpa JavaScript. Pemohon yang belum memiliki email diarahkan ke Pengelola Email Dinas untuk pembuatan akun, menggunakan kontak resmi yang sudah dikonfigurasi.

- Kontrol akun admin, verifikator, dan pimpinan berada di kanan atas: sakelar tema, profil, dan keluar. Form profil/password memakai modal sehingga halaman kerja tetap terbuka. Pesan sukses/validasi tampil di modal; tombol keluar membuka konfirmasi sebelum POST logout.
- Setelah penyimpanan modal, nama/inisial di header serta seluruh token CSRF halaman diperbarui mengikuti regenerasi sesi. Perubahan email tetap membutuhkan password saat ini, dan peran akun tidak dapat diubah melalui profil. Halaman `/profile` tetap menjadi fallback tanpa JavaScript.

- Menu **Akun Pimpinan** hanya tersedia bagi admin. Password minimal 12 karakter dengan huruf besar/kecil, angka, dan simbol. Email harus unik, termasuk terhadap akun nonaktif; role ditetapkan server sebagai `leader` dan pembuatan dicatat di audit log.
- Naskah S&K tanggal 4 Desember 2026 mencakup 10 bagian, nama layanan TTE Ticketing, dan kontak `diskominfo@subang.go.id`. Contoh kategori data spesifik yang tidak diminta formulir dihapus dari template. Isi lainnya mengikuti naskah pengelola, bukan hasil audit kepatuhan hukum.
- Persetujuan baru bisa dicentang setelah seluruh isi S&K ditampilkan hingga bagian akhir. Checkbox tidak otomatis dicentang. Ini kontrol interaksi browser, bukan bukti bahwa pengguna memahami naskah; backend tetap mewajibkan persetujuan.
- Tombol **Lacak Tiket** berada di atas kop instansi, sejajar dengan sakelar tema. Toggle sidebar desktop berada di dekat nama aplikasi.
- Khusus pembaruan akun dan formulir di atas, tidak diperlukan migrasi atau perubahan `.env`. Rilis v1.7.0 secara keseluruhan mencakup fitur lain yang membutuhkan pemeriksaan migration pending. Setelah pemasangan, jalankan `php artisan optimize:clear` dan `php artisan view:cache`.

## Versi rilis, perubahan fitur, dan perbaikan bug

Versi aplikasi adalah **v1.12.4**. Footer menampilkan versi dari [file `VERSION`](VERSION).

| Perubahan sejak v1.3.0 | Cara menggunakan |
| --- | --- |
| Pengalihan tiket aktif | Di halaman admin, klik **Alihkan** atau **Salin nomor** pada baris tiket. Setelah pengalihan, daftar mempertahankan pencarian, filter verifikator, dan halaman yang masih tersedia. |
| Verifikasi data pemohon | Di detail tiket pada HP, kartu **Informasi Pemohon** tampil sebelum **Tindakan Berikutnya** dan **Ringkasan Pemeriksaan AMS**. Ketuk ikon salin di samping NIK, email dinas yang digunakan pada tiket, atau nomor WhatsApp. NIK lengkap hanya bisa disalin oleh verifikator pemegang tiket. |
| Navigasi admin dan verifikator | Pada **Laporan Tiket** dan **Hasil Survei**, klik **Admin** di breadcrumb untuk kembali ke dashboard. Di detail tiket, **Kembali ke antrean** membawa verifikator ke baris tiket dengan filter sebelumnya. |
| Menu akun pada HP | Gunakan kontrol **tema**, **profil**, dan **keluar** di pojok kanan atas. Profil dibuka dalam modal; keluar memerlukan konfirmasi. Kedua aksi berada di bawah nama pengguna. Pada layar mendatar yang pendek, gulir untuk mencapai tombol keluar. |

Label paket Python seperti `v6.20.1` mengidentifikasi paket pemasangan. Untuk riwayat fitur dan prosedur penetapan versi, lihat [catatan perubahan](CHANGELOG.md) dan [kebijakan rilis](docs/VERSIONING.md).

### Riwayat paket implementasi November 2026

- **v6.13 — UX layanan:** filter antrean verifikator **Perlu Tindakan** dan **Menunggu Pemohon** (tetap menghormati kepemilikan tiket), ringkasan hasil AMS tersimpan pada detail tiket, bantuan jika NIK/NIP tidak ditemukan pada formulir publik, dan tombol salin nomor tiket setelah pengajuan berhasil.
- **v6.13–v6.14 — Dashboard admin:** ringkasan **Bulan Berjalan**, **7 Hari Terakhir**, **Semua Waktu**, dan **Tanggal Kustom** dengan tanggal awal/akhir inklusif menurut WIB. *Tiket Masuk* berdasarkan `created_at`, *Selesai dalam Periode* berdasarkan `completed_at`; indikator antrean saat ini dan statistik akumulasi tetap tidak dipengaruhi filter periode.
- **v6.15 — Preset WhatsApp:** tanda tangan pesan dapat memakai **`{nama_verifikator}` atau `{inisial_verifikator}`**. Inisial akun dapat ditulis bebas (maksimum 12 karakter, tanpa karakter kontrol/baris baru), tidak dipaksa huruf kapital, dan kembali ke nama lengkap jika inisial kosong. Preset yang telah disimpan tidak ditimpa.
- **v6.16 — Profil akun:** administrator dan verifikator dapat memperbarui **nama, email login, dan inisial sendiri** melalui `/profile`. Perubahan email mensyaratkan **password saat ini**; perubahan password tetap di form terpisah. Field **Peran** bersifat `readonly` dan telah diberi tampilan read-only seperti field email pada formulir permohonan. Peran dan hak akses tetap ditentukan di backend, bukan oleh input profil.

- **v6.17 — Konsolidasi aset frontend:** 11 CSS dan 10 JS di `public/` menjadi **4 CSS dan 3 JS** (`tte-app`, `tte-request`, `tte-ticket`, `tte-survey`); loader Blade serta regression test diadaptasi. Urutan deklarasi CSS dan logika JS dipertahankan, tanpa perubahan alur bisnis, otorisasi, atau skema database.
- **v6.18.1 — Cache aset otomatis dan penataan test:** URL CSS/JS/icon memakai hash SHA-256 isi file melalui `App\Support\VersionedAsset`; tidak ada nomor `?v=` manual pada Blade. Test Pest dikelompokkan menurut fungsi di `tests/Feature/{Accounts,Public,Tickets,Notifications,Reporting,Surveys,Infrastructure,Presentation}` dan seluruh test dari `tests/Feature/Current` dipindahkan; test tanpa `RefreshDatabase` tetap berdiri sendiri demi menjaga lifecycle. Tidak ada migrasi database atau perubahan alur layanan.
Perubahan profil dan inisial **tidak memerlukan migrasi database**. Uji pada lingkungan development/staging dengan `php artisan test`, termasuk `tests/Feature/Accounts/AccountManagementTest.php`, `tests/Feature/Notifications/WhatsAppTemplatesTest.php`, dan `tests/Feature/Reporting/DashboardAndTicketReportsTest.php`.

---

## Daftar isi

1. [Fitur dan peran pengguna](#1-fitur-dan-peran-pengguna)
2. [Proses bisnis terkini](#2-proses-bisnis-terkini)
3. [Notifikasi WhatsApp dan hasil pelayanan](#3-notifikasi-whatsapp-dan-hasil-pelayanan)
4. [Arsitektur dan persyaratan](#4-arsitektur-dan-persyaratan)
5. [Instalasi lokal](#5-instalasi-lokal)
6. [Instalasi production baru (VPS dan aaPanel)](#6-instalasi-production-baru-vps-dan-aapanel)
7. [Pembaruan deployment pada database existing](#7-pembaruan-deployment-pada-database-existing)
8. [Konfigurasi Google Sheets, email, WhatsApp, dan scheduler](#8-konfigurasi-google-sheets-email-whatsapp-dan-scheduler)
   - [Operasional notifikasi Fonnte dan queue](#operasional-notifikasi-fonnte-dan-queue)
9. [Pengujian dan pemeriksaan penerimaan](#9-pengujian-dan-pemeriksaan-penerimaan)
10. [Operasional, keamanan, dan backup](#10-operasional-keamanan-dan-backup)
11. [Troubleshooting](#11-troubleshooting)
12. [Rute dan struktur proyek](#12-rute-dan-struktur-proyek)
13. [Dokumentasi operasional yang dipertahankan](#13-dokumentasi-operasional-yang-dipertahankan)

---

## 1. Fitur dan peran pengguna

### Layanan yang tersedia

| Kode di database | Nama yang ditampilkan |
| --- | --- |
| `Pendaftaran` | Penerbitan Sertifikat Elektronik / pendaftaran TTE |
| `Reset Passphrase` | Reset Passphrase |
| `Pembaruan` | Pembaruan Sertifikat Elektronik |

### Hak akses

| Kapabilitas | Pemohon (tanpa login) | Verifikator | Administrator | Pimpinan |
| --- | :---: | :---: | :---: | :---: |
| Mengisi formulir permohonan | Ya | — | — | — |
| Mencari NIK 16 digit atau NIP 18 digit melalui direktori | Ya | — | — | — |
| Mengambil tiket baru (*self-claim*) | — | Ya | **Tidak** | — |
| Memeriksa AMS, mengirim pesan layanan, menyelesaikan atau mengembalikan tiket | — | Tiket miliknya | **Tidak** | — |
| Mencatat pengiriman ulang tautan AMS dan mengonfirmasi pemberitahuan WA | — | Tiket miliknya | — | — |
| Mengalihkan penanggung jawab tiket yang sedang diproses | — | — | Ya | — |
| Melihat statistik tiket | — | Statistik pekerjaan sendiri | Statistik keseluruhan | Pemantauan layanan dan verifikator |
| Mengelola akun verifikator | — | — | Ya | — |
| Mengelola template WhatsApp | — | — | Ya | — |
| Melihat laporan tiket dan mengunduh CSV | — | — | Ya | — |
| Mengisi survei melalui signed URL | Ya | — | — | — |
| Melihat hasil survei | — | — | Ya | — |
| Memperbarui profil sendiri (nama, email, inisial) | — | Ya | Ya | Ya |
| Mengubah password sendiri | — | Ya | Ya | Ya |
| Mengirim tautan reset password verifikator | — | — | Ya | — |

Tiket **Baru** diambil sendiri oleh verifikator. Untuk mengganti penanggung jawab tiket **Diproses**, admin membuka **Pengalihan Tiket Aktif** dan memilih **Alihkan** pada baris tiket yang dimaksud. Pilih verifikator tujuan, isi alasan, lalu klik **Simpan pengalihan** dan konfirmasi. Tombol **Batal** kembali ke daftar, sedangkan **Salin nomor** menyalin nomor tiket dari baris tersebut. Sistem mencatat petugas asal, petugas tujuan, dan alasan. Sejak itu, hanya pemilik baru yang dapat melanjutkan pemeriksaan. Admin tetap mengelola akun verifikator dan dapat menonaktifkan akun dengan mempertahankan riwayatnya.

**UX terkini:** antrean verifikator memprioritaskan **Milik Saya**, sedangkan antrean Baru diurutkan dari tiket yang lebih lama; halaman detail menonjolkan layanan diajukan dan panel **Tindakan Berikutnya** berbasis keputusan backend. Admin memiliki Dashboard operasional, Statistik Layanan, rincian laporan dan indikator kesehatan direktori/SMTP/queue di Monitoring & Audit Center yang **informatif saja** (bukan bukti pengiriman email atau keberhasilan scheduler). Preset WA memiliki pratinjau dengan data fiktif dan panduan token di setiap editor. Footer seluruh halaman menampilkan copyright **DiskominfoSubang 2026–tahun berjalan** di kiri serta `vX.X.X` di kanan sesuai file `VERSION` di root repository.

### Formulir permohonan

Pemohon mengisi NIK/NIP, jenis layanan, nomor WhatsApp, data profil, persetujuan pemrosesan data, dan tanda tangan pada kanvas. Nama, jabatan, serta OPD dapat dikoreksi oleh pemohon; NIP tambahan tidak ditampilkan dan NIP tersimpan mengikuti direktori; **alamat email dinas diambil ulang dari direktori pada sisi server** dan tidak boleh diubah lewat browser. UPTD berasal dari direktori.

Tanda tangan pada formulir adalah **bukti persetujuan pengajuan**, bukan TTE tersertifikasi BSrE. Gambar tanda tangan disimpan di penyimpanan privat Laravel, tidak sebagai file publik.

## 2. Proses bisnis terkini

### Status tiket

| Status teknis | Label tampilan | Makna |
| --- | --- | --- |
| `Open` | Baru | Tiket masuk dan belum diambil |
| `In Progress` | Diproses | Sudah diambil verifikator |
| `Done` | Selesai | Penanganan tiket telah ditutup sesuai aturan layanan |
| `Returned` | Perlu Pengajuan Ulang | Jenis permohonan perlu dikoreksi dan pengajuan baru diperlukan |

Tiket mempunyai nomor unik. Tombol **Lepas Tiket** hanya dapat digunakan sebelum ada tindakan penanganan selain aktivitas ambil/lepas. Catatan tindak lanjut bersifat opsional.

### Alur umum

1. Pemohon mengirim formulir dan memperoleh nomor tiket. Verifikator mengambil tiket **Baru** sehingga statusnya menjadi **Diproses**.
2. Pada **Pemeriksaan AMS**, verifikator memilih satu tombol radio untuk setiap pertanyaan yang tampil.

   | Urutan | Pemeriksaan | Kapan dijawab |
   | --- | --- | --- |
   | 1 | Status AMS | Semua jenis layanan: **Sudah Aktivasi**, **NEW** (terdaftar, belum aktivasi), **Belum Daftar** (belum pernah didaftarkan). Hanya Sudah Aktivasi membuka pemeriksaan lanjutan. |
   | 2 | Verifikasi nomor WhatsApp | Setelah memilih **Sudah aktivasi**. |
   | 3 | Penerbitan SE | Setelah status WhatsApp dipilih, termasuk jika nomor belum terverifikasi. |
   | 4 | Status SE | Jika SE sudah terbit, pilih **Aktif**, **Kedaluwarsa**, atau **Dicabut**. |
   | 5 | Kesesuaian dan rekomendasi layanan | Muncul saat perlu penilaian atau klarifikasi. Kondisi yang sudah pasti, seperti SE dicabut, langsung menghasilkan arahan di ringkasan. |

3. Periksa **Ringkasan & tindak lanjut**, tambahkan catatan bila perlu, lalu klik **Simpan Hasil Pemeriksaan AMS**. Mengganti jawaban sebelumnya mengosongkan pilihan pada tahap berikutnya. Saat tiket dibuka lagi, form menampilkan hasil tersimpan.
4. Ikuti panel **Tindakan Berikutnya**. Jika Fonnte AMS aktif, hasil faktual yang relevan otomatis masuk antrean; untuk Reset, Pembaruan dan Pendaftaran Diproses, konfirmasi tindakan AMS yang benar-benar telah dilakukan saat menyimpan pemeriksaan atau gunakan tombol kirim Fonnte. Konfirmasi tindak lanjut setelah memeriksa status penyedia. Jika kanal dinonaktifkan atau fallback manual tersedia, kirim melalui WhatsApp manual. Untuk koreksi layanan, lanjutkan dengan **Kembalikan Permohonan**; konfirmasi Pendaftaran Diproses menyelesaikan penanganan administratif.
5. Setelah tiket **Selesai**, notifikasi akhir beserta tautan survei otomatis diantrekan jika Fonnte AMS aktif; jika tidak, gunakan alur manual. Admin dapat membaca hasil survei yang telah diisi pemohon.

**WhatsApp menggunakan Fonnte API untuk pengiriman otomatis dan tetap menyediakan WhatsApp Web/native sebagai fallback manual.** Tindakan layanan di AMS BSrE tetap dilakukan oleh verifikator, bukan oleh Fonnte. `provider_accepted` bukan bukti pesan sampai; verifikator tetap mengonfirmasi tindak lanjut bila diperlukan. Jalur manual mencatat pembukaan dan konfirmasi petugas. Jangan mengirim ulang melalui jalur manual saat API sedang mengantre, memproses, sudah menerima, atau hasilnya belum pasti. Lihat [panduan operasional Fonnte dan queue](#operasional-notifikasi-fonnte-dan-queue).

### Aturan khusus: Penerbitan SE (`Pendaftaran`)

1. Jika pada AMS akun **Belum Daftar** (`not_registered`), verifikator mendaftarkan akun terlebih dahulu; sistem memilih **Notifikasi 4 — Pendaftaran Diproses**, **bukan** `Aktivasi Akun Diperlukan`.
2. Pesan Pendaftaran Diproses memberikan arahan aktivasi kepada pemohon, tanpa menyatakan SE sudah terbit.
3. Setelah Notifikasi 4 dikirim melalui Fonnte (diterima penyedia) atau jalur manual, verifikator menggunakan **Konfirmasi Tindak Lanjut & Selesaikan Administrasi** (API) atau **Konfirmasi WA & Selesaikan Administrasi** (manual); sistem **otomatis menutup tiket sebagai `Done`** dalam transaksi yang sama.
4. Hasil tersimpan sebagai `actual_process = registration_followup` dan `service_outcome = registration_processed`.
5. Setelah `Done`, **Notifikasi Selesai + Survei** otomatis diantrekan jika Fonnte AMS aktif. Jalur WhatsApp Web/native tetap tersedia sesuai status notifikasi.
6. **Status Done pada skenario ini berarti tindak lanjut administratif selesai, bukan akun sudah aktif atau SE sudah diterbitkan.** Jangan menghitungnya sebagai jumlah sertifikat yang benar-benar terbit.

Alur di atas juga berlaku saat event yang dipilih adalah `registration` pada tiket `Pendaftaran` lain. Jika sistem memilih event berbeda berdasarkan AMS (misalnya `certificate_not_issued`, `certificate_revoked`, atau koreksi layanan), **jangan menganggap tiket otomatis selesai** hanya karena WhatsApp sudah dikonfirmasi.

### Reset Passphrase dan Pembaruan

- Hasil pemeriksaan dimulai dari status **aktivasi akun**, kemudian **WA**, lalu **penerbitan dan keaktifan sertifikat**; tidak boleh langsung menyimpulkan SE aktif hanya dari riwayat pernah terbit.
- Akun berstatus **NEW** pada semua jenis layanan menghasilkan notifikasi WhatsApp `Aktivasi Akun Diperlukan` yang mengarahkan aktivasi melalui email dinas dan tetap pada tiket yang sama. **Belum Daftar** pada Reset/Pembaruan menghasilkan notifikasi `User Belum Terdaftar` agar pendaftaran pertama dikoordinasikan; tiket tidak ditutup otomatis. Data historis `not_activated` dipertahankan tanpa migrasi dan perlu diperiksa ulang sebelum memilih NEW atau Belum Daftar. **Jika setelah tindak lanjut akun telah aktif, WA terverifikasi, dan SE terbit serta aktif**, sistem mengenali riwayat aktivasi pada tiket yang sama dan mengarahkan langsung ke **Tandai Selesai → Notifikasi Selesai + Survei**, tanpa notifikasi Reset/Pembaruan tambahan. Status akhirnya mencatat hasil aktual `certificate_issued`, bukan otomatis `passphrase_reset`/`certificate_renewed`.
- Jika akun sudah aktif tetapi SE **belum terbit**, proses *set passphrase* dan pemeriksaan ulang dilakukan pada **nomor tiket yang sama**. Setelah SE dinyatakan terbit dan aktif serta WA terverifikasi, petugas langsung **Tandai Selesai → Notifikasi Selesai + Survei**.
- Dua jalur tersebut tidak membolehkan penyelesaian jika WA belum terverifikasi atau SE masih belum terbit, expired, atau revoked; keputusan hanya berasal dari pemeriksaan AMS yang dicatat oleh verifikator.
- Jika SE belum terbit, verifikator mengarahkan tindak lanjut *set passphrase* melalui petunjuk resmi BSrE dan dapat melakukan pemeriksaan ulang pada tiket yang sama.
- Jika SE `revoked`, sistem mengarahkan **Penerbitan Ulang** dan tidak menyelesaikan tiket selama belum memenuhi syarat.
- Sertifikat `expired` pada permohonan yang tidak sesuai dapat mengarah ke koreksi **Pembaruan**; sertifikat yang masih expired tidak boleh dianggap selesai.
- Untuk jalur penyelesaian melalui tombol **Tandai Selesai**, backend mensyaratkan akun `activated`, WA `verified`, SE `issued`, dan masa berlaku `active`. Hasil layanan aktual dicatat pada tiket.
- Pada Fonnte AMS aktif, penutupan tiket dengan event tindakan layanan (`reset`, `renewal`, `registration`) dibatasi jika notifikasi belum dibuat dan belum ada konfirmasi manual. Notifikasi `queued`/`sending` juga menghalangi penutupan. Tetap periksa hasil pengiriman sebelum menutup penanganan; keberadaan record saja bukan bukti delivery.

### Kirim ulang tautan AMS BSrE

**Pengiriman pertama** mengikuti alur **Pemeriksaan AMS**. Simpan hasil pemeriksaan beserta konfirmasi tindakan bila relevan. Jika Fonnte AMS aktif, notifikasi yang memenuhi syarat masuk antrean otomatis; periksa status pada **Notifikasi Sesuai AMS** dan konfirmasikan tindak lanjut. Jalur manual tetap tersedia sesuai status.

Jika tautan perlu dikirim ulang, verifikator pemilik tiket dapat menggunakan panel **Kirim Ulang Tautan AMS BSrE** pada tiket **Diproses** atau **Selesai** dengan sumber selain simulasi.

1. Kirim ulang tautan resmi melalui AMS BSrE. Pilih jenis tautannya di tiket: **Aktivasi akun**, **Pembaruan sertifikat**, **Verifikasi nomor WhatsApp**, atau **Reset Passphrase**.
2. Pilih satu alasan: **Tautan belum diterima**, **Tautan kedaluwarsa**, atau **Tautan tidak dapat dibuka**. Centang konfirmasi tindakan di AMS dan klik **Catat Kirim Ulang & Siapkan Notifikasi WA**. Untuk verifikasi nomor, BSrE mengirim tautan langsung melalui chat WhatsApp ke nomor pemohon. Untuk aktivasi, pembaruan sertifikat, dan reset passphrase, BSrE mengirim tautan ke email dinas pemohon.
3. Jika Fonnte AMS aktif, pencatatan tindakan kirim ulang mengantrekan pemberitahuan WhatsApp secara otomatis. Periksa hasil penyedia dan konfirmasikan tindak lanjut; jika memakai jalur manual, buka WhatsApp lalu pilih **Saya Sudah Mengirim Pesan** setelah pengiriman. Pemohon membuka tautan dari BSrE di kanal yang sesuai.

Batasnya **5 pengiriman ulang per tiket dalam 24 jam**, dengan jeda minimal **2 menit** antara dua pengiriman ulang untuk seluruh jenis tautan. Catatan pengiriman pertama dari versi sebelumnya tampil sebagai arsip baca-saja dan dikecualikan dari kedua batas. Setelah pengalihan, petugas baru mencatat tindakannya sendiri.

### Permohonan tidak sesuai

Jika hasil AMS dan klarifikasi menunjukkan jenis layanan perlu diajukan ulang, sistem menampilkan notifikasi koreksi. Setelah pesan dikonfirmasi, verifikator menggunakan **Kembalikan Permohonan** sehingga status menjadi **`Returned` / Perlu Pengajuan Ulang**. Tiket lama tidak dihapus, **bukan** `Done`, tidak dihitung sebagai layanan berhasil, dan **tidak** menerima survei selesai.

## 3. Notifikasi WhatsApp dan hasil pelayanan

Aplikasi mengenali 15 jenis notifikasi WhatsApp. Pesan mengikuti hasil AMS atau tindakan yang sedang dilakukan pada tiket.

**Trigger pengiriman otomatis (Fonnte):**

| Event | Trigger |
| --- | --- |
| `ticket_received` | Permohonan nyata tercatat, kanal WA aktif |
| `activation_required`, `unverified`, `certificate_not_issued`, `certificate_revoked`, `service_mismatch`, `issuance_required`, `unregistered` | Simpan hasil AMS yang relevan |
| `reset`, `renewal`, `registration` | Simpan AMS dengan konfirmasi tindakan telah dilakukan atau tombol kirim Fonnte |
| `completed` | Tiket menjadi `Done` |
| `activation_link`, `renewal_link`, `wa_verify_link`, `reset_resend` | Catat tindakan kirim ulang tautan resmi di AMS |
| `ready_for_completion` | Tidak membuat pesan antara; mengikuti alur penyelesaian |

Semua event selain tanda terima memerlukan `TTE_AMS_WA_ENABLED=true` dan kanal WA aktif. Riwayat manual dan revisi yang tidak berlaku dapat mencegah pengiriman ulang. Penerimaan API tidak otomatis menandai pesan diterima pemohon. Lihat [operasional notifikasi Fonnte dan queue](#operasional-notifikasi-fonnte-dan-queue).

| Event | Judul notifikasi |
| --- | --- |
| `unverified` | Nomor WA Belum Terverifikasi |
| `reset` | Reset Passphrase |
| `activation_link` | Pengiriman Ulang Tautan Aktivasi Akun |
| `renewal_link` | Pengiriman Ulang Tautan Pembaruan Sertifikat |
| `wa_verify_link` | Pengiriman Ulang Tautan Verifikasi Nomor WhatsApp |
| `reset_resend` | Pengiriman Ulang Link Reset Passphrase |
| `renewal` | Pembaruan Sertifikat |
| `registration` | **Pendaftaran Diproses (Notifikasi 4)** |
| `completed` | **Selesai + Survei (Notifikasi 5)** |
| `unregistered` | User Belum Terdaftar |
| `activation_required` | Aktivasi Akun Diperlukan |
| `certificate_not_issued` | SE Belum Terbit |
| `certificate_revoked` | SE Revoke — Penerbitan Ulang |
| `service_mismatch` | Perbaikan Jenis Permohonan |
| `issuance_required` | Penyesuaian ke Penerbitan SE (Belum Pernah Terbit) |

Administrator dapat menyunting pesan pada **`/admin/wa-templates`**. Untuk menerapkan petunjuk kanal pada instalasi lama, jalankan `php artisan db:seed --class=WaTemplatePresetsSeeder` (tambahkan `--force` di production). Seeder melengkapi preset yang belum ada dan memperbarui tiga preset kirim ulang yang masih persis sama dengan teks bawaan lama serta belum ditandai sebagai suntingan admin. Jika preset verifikasi nomor WA sudah dikustomisasi, periksa instruksinya di **Pengiriman Ulang Tautan Verifikasi Nomor WhatsApp**. Pesan yang sudah tersimpan dalam riwayat tiket tetap mengikuti teks saat pencatatan.

### Perbedaan status tiket dan hasil aktual

| Nilai hasil aktual (`service_outcome`) | Makna |
| --- | --- |
| `registration_processed` | Permohonan Penerbitan SE telah diproses secara administratif; **bukan bukti SE terbit** |
| `certificate_issued` | SE berhasil diterbitkan |
| `certificate_reissued` | SE berhasil diterbitkan ulang |
| `certificate_renewed` | SE berhasil diperbarui |
| `passphrase_reset` | Reset Passphrase selesai |

Laporan admin menampilkan status tiket, kategori hasil AMS, rekap per layanan/verifikator, rincian berpaginasi, dan ekspor CSV. Rincian dan CSV memakai filter status, OPD, jenis layanan, verifikator, serta pencarian nomor tiket atau nama pemohon. Keduanya menampilkan UPTD. Rekap keseluruhan tetap dihitung untuk seluruh tiket pada periode terpilih. Indikator **Selesai Selama Periode** dihitung dari tanggal penyelesaian, termasuk tiket yang dibuat pada periode sebelumnya.

### Survei

- Hanya tersedia bagi tiket `Done` melalui **signed URL** Laravel yang berlaku **30 hari sejak waktu tiket diselesaikan** (`completed_at`). URL stabil ketika pesan akhir yang sama dibuka ulang; bukan diperpanjang setiap kali pesan dibuka.
- Setiap tiket hanya menerima **satu respons survei**.
- Isian: nama responden, empat penilaian skala 1–5 (keseluruhan, petugas, kejelasan, kecepatan), dan saran opsional.
- Hasil tersedia untuk administrator di **`/admin/survei`**.
- Nama responden diisi sendiri; tidak ada verifikasi identitas tambahan khusus survei.
- Mengganti `APP_KEY` atau mengubah URL aplikasi secara tidak terkontrol dapat mengganggu validitas tautan lama.

---

## 4. Arsitektur dan persyaratan

**Komponen utama:** Laravel 13, PHP 8.3+, database SQLite/MySQL/PostgreSQL sesuai driver aplikasi, session/cache/queue Laravel, Google Sheets API (sinkronisasi direktori), SMTP (notifikasi inbox/reset password), Fonnte API (pengiriman otomatis), dan WhatsApp Web/native (fallback manual).

| Komponen | Kebutuhan |
| --- | --- |
| PHP | **8.3 atau lebih baru** yang kompatibel dengan `composer.lock` |
| Ekstensi PHP | Persyaratan Laravel/Composer; khususnya PDO database yang dipilih, `mbstring`, `openssl`, `curl`, `xml`, serta GD untuk validasi tanda tangan PNG |
| Composer | Untuk memasang dependency PHP |
| Database | SQLite untuk instalasi sederhana; MySQL dapat dipakai pada lingkungan lebih besar |
| Web server production | Nginx atau Apache dengan document root **`public/`** |
| Node.js/npm | Tidak wajib untuk menjalankan aset CSS/JS yang saat ini disajikan langsung dari `public/`; dipakai jika membangun aset Vite |
| Google Sheets | Service account dengan hak **Viewer** ke spreadsheet yang relevan |
| SMTP | Diperlukan untuk email tiket baru ke inbox operasional dan tautan reset password petugas |
| Queue worker | Diperlukan bila `QUEUE_CONNECTION=database`; email tiket baru dijalankan sebagai queued notification |

**Tidak ada koneksi API langsung untuk mengubah akun atau sertifikat di AMS BSrE.** Pemeriksaan AMS dan tindak lanjut dilakukan petugas secara manual, lalu hasilnya dicatat pada aplikasi.

## 5. Instalasi lokal

Berlaku untuk macOS, Linux, atau WSL2. Contoh perintah berikut menggunakan shell Bash/Zsh.

### 5.1 Clone dan pasang dependency

```bash
git clone https://github.com/ajung5/TTE-Ticketing.git
cd TTE-Ticketing

php -v
composer --version
composer install
cp .env.example .env
```

Untuk **instalasi baru saja**, buat kunci aplikasi:

```bash
php artisan key:generate
```

> **Jangan jalankan `key:generate` lagi** apabila `.env` dan database berasal dari instalasi yang telah berisi data. Kunci ini digunakan oleh enkripsi kolom dan token aplikasi.

### 5.2 Konfigurasi `.env` lokal

Contoh minimal dengan SQLite:

```dotenv
APP_NAME="TTE Ticketing"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
APP_LOCALE=id
APP_FALLBACK_LOCALE=en

DB_CONNECTION=sqlite
DB_DATABASE=/PATH/ABSOLUT/TTE-Ticketing/database/database.sqlite

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
MAIL_MAILER=log
```

Ganti `DB_DATABASE` dengan path absolut yang benar di komputer Anda. Jika `DB_DATABASE` tidak diisi, `config/database.php` menggunakan file `database/database.sqlite` di direktori proyek.

Buat file SQLite bila belum ada:

```bash
touch database/database.sqlite
php artisan config:clear
php artisan migrate
```

**Alternatif MySQL lokal:** buat database kosong dan ganti bagian koneksi:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tte_ticketing
DB_USERNAME=USER_MYSQL_LOKAL
DB_PASSWORD=PASSWORD_MYSQL_LOKAL
```

### 5.3 Seeder pertama kali: tanpa kredensial di `.env`

**Jalankan pada terminal interaktif** (bukan `--no-interaction`):

```bash
php artisan db:seed --class=DatabaseSeeder
```

Jika role belum ada, `TteBaselineSeeder` akan meminta **akun admin** dan **akun verifikator** berupa email, nama, inisial, password, dan konfirmasi password. Password diketik pada prompt **tersembunyi**. Atur password **12–72 byte**, mengandung huruf besar, huruf kecil, angka, dan simbol.

- Tidak ada password akun default, akun demo, atau variabel `TTE_BASELINE_*` yang perlu dimasukkan ke `.env`.
- Seeder hanya menyimpan **hash password** dalam database.
- Jika akun dengan role tersebut sudah tersedia, provisioning tidak diulang; password dan profil existing tidak diubah.
- Seeder mengisi **15 preset WhatsApp** yang belum ada, tanpa menimpa template kustom.
- Seeder **tidak membuat tiket, survei, atau pegawai dummy**.
- Fresh install tidak membuat tabel `webhook_events` (legacy Zoho); `tickets.source` default `direct`. Kolom `external_submission_id` tetap diperlukan untuk idempotensi form internal.
- Audit migration/seeder dan prosedur instalasi bersih: [`docs/FRESH-INSTALL-DATABASE.md`](docs/FRESH-INSTALL-DATABASE.md).
- Penambahan verifikator setelah bootstrap dilakukan melalui **Manajemen Verifikator** di akun admin.

### 5.4 Sinkronisasi direktori email

Tanpa data direktori yang masih berlaku, pemeriksaan NIK/NIP pada formulir publik tidak akan berhasil. Konfigurasikan Google Sheets sesuai [bagian 8](#8-konfigurasi-google-sheets-email-whatsapp-dan-scheduler), lalu jalankan:

```bash
php artisan tte:sync-email-directory
```

Untuk development, impor CSV dengan header yang sama dapat digunakan:

```bash
php artisan tte:sync-email-directory --csv=/path/ke/direktori-uji.csv
```

Gunakan **data sintetis** pada lingkungan pengujian, kecuali terdapat dasar dan izin pengolahan data nyata.

### 5.5 Jalankan aplikasi dan test

```bash
php artisan optimize:clear
php artisan serve --host=127.0.0.1 --port=8000
```

Buka:

- Formulir: <http://127.0.0.1:8000/permohonan>
- Login petugas: <http://127.0.0.1:8000/login>

Di terminal terpisah:

```bash
php artisan test --compact
php artisan route:list
php artisan schedule:list
```

`phpunit.xml` telah menetapkan **SQLite `:memory:`** dan konfigurasi testing terisolasi. Pastikan ekstensi `pdo_sqlite` tersedia. Bersihkan config cache sebelum menjalankan suite pada mesin developer. Jangan menjalankan test pada database nyata/production.

> Aset yang dipakai UI saat ini berada langsung di `public/css` dan `public/js`; `npm install`/`npm run build` tidak diperlukan untuk sekadar menjalankan tampilan yang ada. Jika suatu saat source aset Vite dikembangkan, jalankan proses build sesuai `package.json`.

---

## 6. Instalasi production baru (VPS dan aaPanel)

Contoh ini menggunakan Linux + aaPanel dan **SQLite**, sesuai pola deployment awal `tte-ticket.my.id`. Untuk domain lain, sesuaikan path. **Ini panduan instalasi baru dengan database kosong; jangan diterapkan mentah-mentah pada database existing.**

### 6.1 Prasyarat server

1. Sediakan PHP 8.3+ dan extension yang lolos `composer check-platform-reqs`.
2. Pasang Composer; pastikan PHP **CLI** dan **PHP-FPM** menjalankan versi/extension yang sesuai.
3. Aktifkan HTTPS/TLS dan arahkan HTTP ke HTTPS.
4. Di pengaturan Website aaPanel, set **document root** ke `/www/wwwroot/tte-ticket.my.id/public` (bukan root proyek).
5. Pastikan proses PHP-FPM memiliki izin tulis ke `storage/`, `bootstrap/cache/`, file SQLite, dan folder SQLite. Jangan memberikan izin tulis luas ke seluruh kode.
6. Simpan kredensial Google **di luar web root** dan jangan commit `.env` ke Git.

### 6.2 Deploy kode dan dependency

Contoh lokasi proyek:

```bash
cd /www/wwwroot
# Clone sekali saja pada server baru (jangan overwrite directory existing):
git clone https://github.com/ajung5/TTE-Ticketing.git tte-ticket.my.id
cd /www/wwwroot/tte-ticket.my.id

composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
cp .env.example .env
```

Jika aaPanel sudah membuat direktori situs sebelumnya, sesuaikan langkah cloning dengan lokasi repository yang sebenarnya. Jangan menghapus isi direktori produksi untuk memaksakan `git clone`.

### 6.3 Konfigurasi `.env` production

**Jangan commit contoh berikut sebagai `.env` nyata.** Gunakan secret unik untuk server. `APP_KEY` hanya boleh dibuat pada instalasi baru.

```dotenv
APP_NAME="TTE Ticketing"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://tte-ticket.my.id
APP_LOCALE=id
APP_FALLBACK_LOCALE=en

LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=warning

DB_CONNECTION=sqlite
DB_DATABASE=/www/wwwroot/tte-ticket.my.id/database/database.sqlite

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local

TTE_SERVICE_NAME="Layanan TTE Kabupaten Subang"
# Versi rilis: baca file VERSION di root (bukan dari .env).
TTE_NEW_TICKET_INBOX_EMAIL=inbox-operasional@domain-anda
TTE_EMAIL_SHEET_ID=ISI_ID_SPREADSHEET
TTE_EMAIL_SHEET_RANGE="Data ASN Merge!A1:R"
TTE_GOOGLE_SERVICE_ACCOUNT_JSON=/etc/tte-ticket/google-credentials.json
TTE_EMAIL_DIRECTORY_MAX_AGE_HOURS=24
TTE_EMAIL_ADMIN_CONTACT_WA=628XXXXXXXXXX

MAIL_MAILER=smtp
MAIL_HOST=SMTP_HOST_ANDA
MAIL_PORT=587
MAIL_USERNAME=SMTP_USERNAME
MAIL_PASSWORD=SMTP_SECRET
MAIL_FROM_ADDRESS=alamat-pengirim@domain-anda
MAIL_FROM_NAME="${APP_NAME}"
```

Isi `APP_KEY` melalui `php artisan key:generate` **hanya** jika instalasi baru dan database masih kosong. Jangan menyalin kunci production dari lingkungan development. `MAIL_MAILER=log` hanya untuk development; SMTP valid diperlukan untuk notifikasi inbox operasional dan reset password. Jika `QUEUE_CONNECTION=database`, pastikan worker dipantau dan berjalan terus-menerus. Versi aplikasi sekarang dibaca dari file Git-tracked `VERSION`; `TTE_APP_VERSION` di `.env` tidak lagi dipakai. Nomor paket patch bukan nomor rilis aplikasi.

**Zona waktu:** `config/app.php` pada commit acuan masih menggunakan `UTC` secara hard-coded. Tampilan dan periode laporan yang relevan menggunakan `Asia/Jakarta` secara eksplisit. Menambahkan `APP_TIMEZONE=Asia/Jakarta` ke `.env` **tidak otomatis** mengubah konfigurasi tersebut tanpa perubahan source.

### 6.4 SQLite: file dan permission yang benar

```bash
cd /www/wwwroot/tte-ticket.my.id
touch database/database.sqlite
ls -ld database
ls -l database/database.sqlite
```

Identifikasi terlebih dahulu user PHP-FPM dari pengaturan aaPanel atau proses OS. **Hanya jika** PHP-FPM benar-benar berjalan sebagai `www`, contoh izin berikut dapat digunakan:

```bash
sudo chown www:www database database/database.sqlite
sudo chmod 750 database
sudo chmod 640 database/database.sqlite
```

Proses PHP-FPM harus dapat **menulis pada file dan folder database**, sebab SQLite dapat membuat file jurnal sementara di folder yang sama. Sesuaikan owner/group serta permission untuk `storage/` dan `bootstrap/cache/` berdasarkan user yang benar. Jangan gunakan `chmod 777` atau `chmod -R 777`.

**Jika sudah ada database:** backup dahulu; jangan memakai `touch`/`chown` sebagai pengganti audit permission dan struktur database. Larangan `migrate:fresh` berlaku mutlak untuk data produksi.

### 6.5 Migration, provisioning akun, dan sinkronisasi

Lakukan secara berurutan:

```bash
cd /www/wwwroot/tte-ticket.my.id

# Hanya instalasi baru: buat APP_KEY satu kali.
php artisan key:generate

php artisan config:clear
php artisan migrate --force

# Harus dijalankan dari terminal SSH/aaPanel yang INTERAKTIF.
# Jangan tambahkan --no-interaction: seeder akan meminta akun awal.
php artisan db:seed --class=DatabaseSeeder --force

# Jika Google Sheets dan service account sudah siap:
php artisan tte:sync-email-directory

php artisan migrate:status
php artisan schedule:list
php artisan about
```

Jangan menjalankan `php artisan key:generate` dua kali. **Jika `.env` sudah mempunyai `APP_KEY` yang sah, lewati baris tersebut.**

Seeder akan membuat admin/verifikator hanya ketika masing-masing role belum tersedia; password dimasukkan secara tersembunyi dan tidak disimpan ke `.env`.

Setelah berhasil dan semua pengujian penerimaan selesai, aktifkan optimasi cache:

```bash
php artisan optimize
```

### 6.6 Scheduler sinkronisasi Google Sheets

Di aaPanel, atur cron **setiap menit** untuk menjalankan Laravel Scheduler (ganti `/PATH/KE/PHP` dengan path executable PHP CLI yang benar pada server):

```cron
* * * * * cd /www/wwwroot/tte-ticket.my.id && /PATH/KE/PHP artisan schedule:run >> /dev/null 2>&1
```

Laravel menjadwalkan `tte:sync-email-directory` **setiap 5 menit** bila ID spreadsheet dan lokasi JSON service account terisi. Cron di atas tetap berjalan **setiap menit** agar Laravel dapat memanggil tugas saat jatuh tempo. Sumber jadwal ada di [routes/console.php](routes/console.php).

Perintah pertama menampilkan jadwal. Perintah kedua langsung menjalankan sinkronisasi.

```bash
php artisan schedule:list
php artisan tte:sync-email-directory
```

Setiap sinkronisasi yang sukses memperbarui `email_directory_sync_states.last_success_at`, termasuk ketika seluruh data pegawai sama. Untuk mengecek waktu keberhasilan terakhir dan jumlah baris tanpa menjalankan impor, gunakan perintah berikut dari root aplikasi.

```bash
php artisan tinker --execute="dump(DB::table('email_directory_sync_states')->where('name', 'email_directory')->first(['last_success_at', 'row_count']));"
```

Dengan `TTE_EMAIL_DIRECTORY_MAX_AGE_HOURS=24`, lookup berhenti memakai direktori jika keberhasilan terakhir sudah lebih dari 24 jam. Jika waktu keberhasilan terus tertinggal, periksa eksekusi cron dan keluaran perintah sinkronisasi manual. Daftar jadwal hanya menunjukkan tugas yang terdaftar.

### 6.7 Pemeriksaan setelah deployment

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, dan HTTPS aktif.
- [ ] Document root menunjuk ke `public/`; `.env`, `vendor/`, dan `storage/app/private/` tidak bisa diakses dari web.
- [ ] Halaman `/up`, `/permohonan`, dan `/login` memberi respons yang sesuai.
- [ ] Login admin dan verifikator berhasil; admin tidak bisa mengklaim/mengerjakan tiket.
- [ ] Pencarian NIK/NIP bekerja menggunakan direktori yang masih valid **hanya pada lingkup akses yang diizinkan**.
- [ ] Pengajuan mengeluarkan nomor tiket; tanda tangan tersimpan privat.
- [ ] Self-claim, pemeriksaan AMS, notifikasi WhatsApp, Pendaftaran Diproses → `Done` → survei, dan status `Returned` telah diuji.
- [ ] Email tiket baru diterima **satu inbox operasional** (`TTE_NEW_TICKET_INBOX_EMAIL`) melalui worker queue; email reset password petugas terkirim dari SMTP yang sah.
- [ ] Scheduler dan backup berjalan; proses **restore** pernah diuji.
- [ ] Statistik, pagination, rincian laporan, dan ekspor CSV tampil konsisten.

**Production belum dinyatakan siap hanya karena deployment sukses.** Lakukan UAT dengan data uji dan verifikasi kontrol keamanan sebelum membuka formulir kepada masyarakat/pegawai secara luas.

---

## 7. Pembaruan deployment pada database existing

Migrasi `2026_11_20_150000_add_link_type_to_ticket_reset_resends` menambahkan jenis tautan ke riwayat yang sudah ada. Baris historis mendapat nilai `reset_link`. Jalankan migrasi yang tertunda dan seeder preset sesuai langkah di bawah. [Daftar migrasi](database/migrations)

Prinsipnya:

1. Backup database **dan** `storage/app/private`, `.env` serta `APP_KEY` terlebih dahulu. Simpan backup di lokasi aman terpisah.
2. Catat commit terakhir yang sudah berjalan dan periksa perubahan source yang akan dipasang.
3. Jalankan `php artisan migrate:status` dan cocokkan dengan skema aktual; jangan berasumsi migration gabungan yang berubah otomatis memperbaiki tabel lama.
4. Perbarui kode sesuai commit yang akan dirilis lalu jalankan `composer install --no-dev --optimize-autoloader --no-interaction`. Pertahankan konfigurasi dan penyimpanan production, termasuk file SQLite beserta jurnalnya jika dipakai. Perintah `composer setup` diperuntukkan bagi lingkungan baru karena memanggil `key:generate`.
5. Jalankan `php artisan optimize:clear`, kemudian `php artisan migrate --force` **setelah** memeriksa migration pending.
6. Untuk memasang preset WhatsApp baru pada instalasi yang sudah memiliki akun, jalankan `php artisan db:seed --class=WaTemplatePresetsSeeder --force`. Seeder mengisi preset yang belum ada. Khusus `activation_link`, `renewal_link`, dan `wa_verify_link`, teks bawaan lama diperbarui hanya jika isinya masih persis sama dan `updated_by` bernilai `NULL`. Suntingan admin dan pesan yang sudah dicatat pada tiket tetap utuh.
7. Periksa proses bisnis pada staging sebelum menerapkan ke pengguna nyata.

**JANGAN jalankan** pada database existing:

```text
php artisan migrate:fresh
php artisan migrate:reset
php artisan db:wipe
php artisan migrate:rollback    # tanpa rencana rollback yang tervalidasi
php artisan key:generate       # jika APP_KEY sudah pernah dipakai untuk data nyata
```

Jika database berasal dari versi sebelum konsolidasi, lakukan **audit skema aktual** dan rencana migrasi khusus. Migration kompatibilitas yang ada tidak menjamin semua variasi skema historis sudah terselesaikan. **Jangan mengganti `DB_CONNECTION=sqlite` menjadi `mysql` tanpa prosedur migrasi data.**

## 8. Konfigurasi Google Sheets, email, WhatsApp, dan scheduler

### Direktori email dinas (Google Sheets)

Header spreadsheet minimal:

```text
NIK atau NIP | Email Gov
```

Header yang juga dikenali antara lain `NAMA`, `NIP`, `JABATAN`, `NAMA UNOR`, `UNIT KERJA`, dan `UPTD`. NIK harus berupa **16 digit**, NIP **18 digit** jika dipakai sebagai identifier, dan kolom spreadsheet perlu diperlakukan sebagai teks agar nol di depan tidak hilang.

Konfigurasi yang dibaca `config/email_directory.php`:

| Variabel | Fungsi |
| --- | --- |
| `TTE_EMAIL_SHEET_ID` | ID Google Spreadsheet |
| `TTE_EMAIL_SHEET_RANGE` | Nama sheet dan rentang, mis. `Data ASN Merge!A1:R` |
| `TTE_GOOGLE_SERVICE_ACCOUNT_JSON` | **Path server** menuju JSON service account; bukan path laptop lokal |
| `TTE_EMAIL_DIRECTORY_MAX_AGE_HOURS` | Batas umur sinkronisasi terakhir; default kode **168 jam** |
| `TTE_EMAIL_ADMIN_CONTACT_WA` | Nomor WA helpdesk pengelola email, format `628...` |

Bagikan Google Sheet kepada email service account sebagai **Viewer**. JSON service account hanya disimpan pada lokasi privat server dengan izin minimum. Aplikasi mengambil data menggunakan Google Sheets API dengan scope `spreadsheets.readonly`.

Jika pemohon memasukkan NIK/NIP yang tidak ditemukan atau tidak memiliki email dinas, aplikasi menampilkan arahan menghubungi pengelola email. Email pada tiket selalu diambil dari direktori, bukan dari input browser.

<!-- TTE_CERTIFICATE_SERVICE_FILTER_V2 -->
### Penyaringan jenis permohonan berdasarkan status SE

Setelah lookup NIK/NIP, formulir menggunakan status sertifikat dan tanggal berakhir dari direktori email (bukan nilai yang dikirim browser).

| Status direktori | Pilihan layanan yang sesuai |
| --- | --- |
| `Issued` / Aktif (belum lewat tanggal berakhir) | Reset Passphrase |
| `Expired` atau Issued/Aktif dengan tanggal berakhir telah lewat | Pembaruan Sertifikat Elektronik |
| `Revoke` / `Revoked` | Pembaruan Sertifikat Elektronik |
| Belum Terbit | Penerbitan Sertifikat Elektronik |
| Tidak diketahui atau ambigu | Tidak dipaksakan; verifikasi AMS oleh petugas |

Jika pilihan tidak sesuai, dialog peringatan tampil saat pilihan berubah atau lookup berhasil mengungkap ketidaksesuaian. Dialog memuat status dan tanggal berakhir SE (atau keterangan tanggal belum tersedia). Tombol **Pilih layanan yang sesuai** memperbarui pilihan; menutup dialog mengosongkan pilihan yang salah. Pengajuan tidak dikirim otomatis. Backend memeriksa kembali direktori saat submit, termasuk jika data berubah setelah lookup. Status Revoke tetap harus diperiksa melalui AMS untuk kebutuhan penerbitan ulang; pemilihan Pembaruan pada formulir tidak berarti sertifikat dicabut dapat langsung diperbarui. Tidak ada perubahan aturan AMS, auto-close, Fonnte, atau data historis.

Uji pada database testing terisolasi:

```bash
php artisan test tests/Feature/Public/CertificateRecommendationTest.php
```

### Pengamanan lookup NIK/NIP

Pada versi ini, endpoint `/permohonan/cek-nik` menerima NIK/NIP dan dapat mengembalikan **nama, NIP, email dinas lengkap, jabatan, OPD, dan UPTD**. Pembatasan aplikatif yang ada adalah **6 pencarian/menit dan 120/hari per IP**, selain validasi dan session/CSRF. **Tidak terdapat OTP atau validasi email pemohon.**

Karena itu:

- Jangan menganggap rate limit sebagai bukti identitas.
- Untuk operasional terbatas, pertimbangkan akses melalui intranet/VPN atau daftar jaringan yang disetujui pengelola.
- Jika harus dibuka ke internet, tetapkan kontrol tambahan terhadap enumerasi serta evaluasi perlindungan data pribadi sebelum go-live; kebutuhan ini **belum diselesaikan oleh source saat ini**.
- Jika menggunakan reverse proxy/WAF, pastikan IP klien yang diterima Laravel benar; salah konfigurasi IP dapat mengurangi efektivitas rate limit.

### Email tiket baru dan reset password

Saat tiket baru berstatus `Open` diterima dari formulir publik internal Laravel, sistem membuat **satu notifikasi email ke inbox operasional**, bukan mengirim ke seluruh verifikator. Penerima ditentukan oleh `TTE_NEW_TICKET_INBOX_EMAIL` pada `.env`. Isi pesan hanya memuat nomor tiket, jenis layanan, waktu masuk (WIB), status, dan tautan menuju aplikasi; tidak menyertakan NIK, nomor WA, atau tanda tangan. Template berada di `app/Notifications/NewTicketCreatedNotification.php`, sedangkan pengiriman di `app/Services/NewTicketEmailNotifier.php`. Notifikasi ini memakai queue; pastikan worker berjalan dan pantau `php artisan queue:failed`.

Reset password admin/verifikator menggunakan `app/Notifications/TtePasswordResetNotification.php` dan dikirim ke **email akun masing-masing** (bukan inbox operasional). Admin dapat mengirim tautan reset dari **Manajemen Verifikator**. Konfigurasi `MAIL_*` harus menunjuk SMTP valid pada production. Petunjuk rinci: [`docs/PANDUAN-EMAIL-SMTP-DAN-RESET.md`](docs/PANDUAN-EMAIL-SMTP-DAN-RESET.md).

### WhatsApp Fonnte API, Web, dan aplikasi native

Pengiriman otomatis menggunakan Fonnte dan database outbox `applicant_notifications`. Template hasil AMS tetap dikelola admin; placeholder seperti `{nama_pemohon}`, `{nomor_tiket}`, `{hasil_aktual}`, dan `{survey_url}` dirender oleh aplikasi. Tanda terima dikirim dengan flag WA aktif; hasil AMS, notifikasi akhir dan pemberitahuan kirim ulang memerlukan flag AMS aktif. Event tindakan layanan memerlukan konfirmasi tindakan AMS. Pengiriman ulang hasil identik menggunakan kunci revisi agar tidak terjadi duplikasi; notifikasi lama yang masih mengantre dapat ditandai `superseded`. WhatsApp Web/native merupakan fallback manual. Tiket simulasi tidak mengirim pesan nyata.

### Operasional notifikasi Fonnte dan queue

<!-- TTE_NOTIFICATION_RUNBOOK_START -->

Panduan ini berlaku untuk integrasi Fonnte dan trigger AMS pada branch `main` setelah commit `bdff2475`. Jalankan perintah dari root repository. Contoh lokal macOS: `cd ~/Dev/TTE-Ticketing`. Pada production gunakan direktori deployment dan user layanan yang sesuai; kelola worker melalui Supervisor/systemd serta scheduler melalui cron yang sudah dikonfigurasi, bukan menjalankan worker ganda.

#### 1. Konfigurasi dan persiapan

Tambahkan atau sesuaikan variabel berikut pada `.env` (pertahankan kredensial asli; jangan commit `.env`):

```dotenv
TTE_APPLICANT_WA_ENABLED=true
TTE_AMS_WA_ENABLED=true
FONNTE_TOKEN=TOKEN_FONNTE_VALID
TTE_APPLICANT_EMAIL_ENABLED=false
QUEUE_CONNECTION=database
DB_QUEUE_RETRY_AFTER=90
```

Aktifkan email pemohon hanya jika SMTP sudah dikonfigurasi dan diuji. Token pada contoh adalah placeholder. `retry_after` harus lebih besar daripada timeout worker (60 detik). Pada development, jika variabel shell menimpa `.env`, gunakan:

```bash
cd ~/Dev/TTE-Ticketing
unset FONNTE_TOKEN TTE_APPLICANT_WA_ENABLED TTE_AMS_WA_ENABLED TTE_APPLICANT_EMAIL_ENABLED QUEUE_CONNECTION DB_QUEUE_CONNECTION
php artisan config:clear
php artisan migrate:status
```

Jika ada migrasi outbox, metadata provider, atau revisi AMS yang pending, lakukan backup dan jalankan `php artisan migrate` pada lingkungan yang benar sebelum mengaktifkan fitur. Jangan gunakan `migrate:fresh` atau `key:generate` pada instalasi existing.

Periksa konfigurasi efektif tanpa mencetak token:

```bash
php artisan tinker --execute='
dump([
    "environment" => app()->environment(),
    "queue_connection" => config("queue.default"),
    "notification_queue" => config("applicant_notifications.queue"),
    "retry_after" => config("queue.connections.database.retry_after"),
    "whatsapp_enabled" => config("applicant_notifications.whatsapp_enabled"),
    "ams_whatsapp_enabled" => config("applicant_notifications.ams_whatsapp_enabled"),
    "ams_ready" => app(\App\Services\AmsWhatsAppNotifier::class)->enabled(),
    "email_enabled" => config("applicant_notifications.email_enabled"),
    "token_length" => strlen((string) config("applicant_notifications.fonnte_token")),
]);'
```

Target: `database`, `notifications`, kedua flag WA dan `ams_ready` bernilai `true`, token tersedia. Panjang token bukan bukti token valid. Periksa flag `.env` tanpa membaca token:

```bash
grep -nE '^(TTE_APPLICANT_WA_ENABLED|TTE_AMS_WA_ENABLED|TTE_APPLICANT_EMAIL_ENABLED|QUEUE_CONNECTION|DB_QUEUE_RETRY_AFTER)=' .env
```

#### 2. Menjalankan dan mengecek worker

Jalankan worker di terminal tersendiri (pilih salah satu):

```bash
php artisan queue:work database --queue=notifications,default --tries=1 --timeout=60 --sleep=1 --verbose
```

```bash
composer dev:notifications
```

Script Composer hanya mendengarkan antrean `notifications`; command pertama juga memproses `default` (termasuk email operasional). Worker akan melakukan pengiriman nyata terhadap job yang menunggu. Jangan menjalankan kedua command tanpa kebutuhan yang jelas.

Terminal terpisah untuk scheduler lokal:

```bash
php artisan schedule:work
```

Pemeriksaan proses dan jadwal:

```bash
ps -axo pid,etime,command | grep -E '[a]rtisan (queue:work|queue:listen|schedule:work|schedule:run)'
php artisan schedule:list
```

Pastikan proses berasal dari instalasi yang tepat dan mendengarkan queue `notifications`. Daftar proses dan jadwal tidak membuktikan job berhasil diproses. Scheduler menjalankan `tte:dispatch-applicant-notifications` setiap menit.

Setelah perubahan kode atau `.env`, hentikan worker lokal lama secara graceful, pastikan konfigurasi baru terbaca, dan restart web server bila perlu:

```bash
php artisan config:clear
php artisan queue:restart
```

`queue:restart` hanya memberikan sinyal agar worker berhenti setelah job berjalan selesai; tidak membuat proses baru. Pada lokal tanpa process manager, jalankan kembali command worker setelah proses lama berhenti. Pastikan terminal worker juga tidak mempunyai variabel shell lama. Di production gunakan process manager yang dikonfigurasi untuk restart otomatis dan ikuti prosedur cache deployment.

#### 3. Pemeriksaan API Fonnte

Pemeriksaan konfigurasi lokal (tanpa mengirim):

```bash
php artisan tte:notification-test whatsapp
```

Pemeriksaan Device Profile (request ke Fonnte, bukan pengiriman pesan):

```bash
php artisan tinker --execute='
$r = \Illuminate\Support\Facades\Http::asForm()
    ->withHeaders(["Authorization" => config("applicant_notifications.fonnte_token")])
    ->connectTimeout(5)->timeout(15)
    ->post("https://api.fonnte.com/device");
dump([
    "http_status" => $r->status(),
    "status" => $r->json("status"),
    "device_status" => $r->json("device_status"),
    "package" => $r->json("package"),
    "quota" => $r->json("quota"),
    "expired" => $r->json("expired"),
    "reason" => $r->json("reason"),
]);'
```

HTTP 200 saja tidak cukup: periksa `status=true`, `device_status=connect`, kuota/masa aktif bila tersedia. Jika token ditolak atau perangkat terputus, perbaiki di Fonnte dahulu. Jangan membagikan respons mentah, nomor perangkat, atau token.

Uji langsung (mengirim **satu pesan nyata**, tanpa outbox/queue; gunakan nomor uji milik sendiri dalam format `628...`):

```bash
php artisan tte:notification-test whatsapp --to=628XXXXXXXXXX --send
```

Pastikan nomor tujuan sudah diganti. Respons `provider_accepted` hanya berarti permintaan diterima Fonnte. Cocokkan `provider_message_id` dengan Message History Fonnte dan pastikan pesan benar-benar diterima. Jika uji langsung berhasil tetapi aplikasi tidak, periksa trigger, outbox, dan worker.

#### 4. Pemeriksaan outbox dan database

```bash
php artisan tte:notification-status --limit=20
php artisan tte:notification-status --id=5
```

ID 5 hanya contoh. Daftar mencakup metadata provider tanpa membocorkan penerima/payload. `provider_process` merupakan snapshot respons awal, bukan status delivery terkini.

Periksa 20 notifikasi WhatsApp terakhir beserta event aktual:

```bash
php artisan tinker --execute='
dump(\App\Models\ApplicantNotification::where("channel", "whatsapp")
    ->latest("id")->limit(20)->get()->map(fn($n) => [
        "id" => $n->id, "ticket_id" => $n->ticket_id,
        "event_key" => $n->event_type,
        "event" => $n->payload["event"] ?? $n->event_type,
        "status" => $n->status, "attempts" => $n->attempts,
        "error" => $n->error_code, "message_id" => $n->provider_message_id,
        "process" => $n->provider_process,
        "created_at" => $n->created_at?->timezone("Asia/Jakarta")->format("Y-m-d H:i:s"),
        "accepted_at" => $n->accepted_at?->timezone("Asia/Jakarta")->format("Y-m-d H:i:s"),
    ])->toArray());'
```

Periksa satu tiket (ganti `149` dengan ID tiket, bukan ID notifikasi):

```bash
php artisan tinker --execute='
dump(\App\Models\ApplicantNotification::where("ticket_id", 149)->get()->map(fn($n) => [
    "id" => $n->id, "channel" => $n->channel,
    "event" => $n->payload["event"] ?? $n->event_type,
    "status" => $n->status, "attempts" => $n->attempts,
    "error" => $n->error_code, "message_id" => $n->provider_message_id,
])->toArray());'
```

Rekap status:

```bash
php artisan tinker --execute='
dump(\App\Models\ApplicantNotification::selectRaw("channel, status, COUNT(*) as total")
    ->groupBy("channel", "status")->orderBy("channel")->get()->toArray());'
```

Tampilkan job database (tanpa payload, yang bisa memuat data sensitif):

```bash
php artisan tinker --execute='
dump(\Illuminate\Support\Facades\DB::connection(config("queue.connections.database.connection"))
    ->table(config("queue.connections.database.table"))
    ->select("id", "queue", "attempts", "reserved_at", "available_at")
    ->orderBy("id")->limit(100)->get()->toArray());
dump(["queue_size" => \Illuminate\Support\Facades\Queue::connection("database")->size("notifications")]);'
php artisan queue:failed
```

`failed_jobs` berbeda dengan status `failed` pada outbox: job Laravel dapat selesai normal walaupun Fonnte menolak permintaan. `queued` dengan `attempts > 0` dapat berarti notifikasi sebelumnya gagal dan diantrekan kembali. `reserved_at=null` berarti job belum dipesan pada saat pemeriksaan; bukan bukti pasti worker mati.

#### 5. Monitoring dan recovery

```bash
php artisan pail
```

```bash
tail -F storage/logs/laravel.log | grep --line-buffered -Ei 'fonnte|notification|provider_rejected|provider_token_invalid|queue unavailable|worker_interrupted'
```

Sesuaikan nama file jika menggunakan daily log. `pail` membutuhkan dependency development dan dukungan runtime yang sesuai. Monitor status berkala pada macOS/Linux (hentikan dengan Ctrl+C):

```bash
while true; do
    clear
    date
    php artisan tte:notification-status --limit=10
    sleep 5
done
```

Recovery satu kali:

```bash
php artisan tte:dispatch-applicant-notifications
```

Recovery memproses maksimal 100 record `queued` yang belum didispatch atau dispatch terakhir lebih dari 5 menit, serta menandai `sending` yang tertahan lebih dari 5 menit sebagai `unknown`. Worker aktif dapat mengirim pesan nyata. Tidak otomatis retry `failed`, `unknown`, atau `provider_accepted`. Gunakan tombol **Coba lagi** hanya untuk record `failed`/`disabled` yang masih relevan setelah penyebab diperbaiki; jangan mengubah status dengan SQL, `queue:clear`, atau retry massal untuk mengatasi ketidakpastian delivery.

#### 6. Interpretasi status dan error

| Status | Arti dan tindakan |
| --- | --- |
| `queued` | Menunggu worker; cek database job dan proses worker. |
| `sending` | Job telah mulai mengirim; cek runtime dan API. |
| `provider_accepted` | Fonnte menerima permintaan; cek Message History dan penerima. |
| `smtp_accepted` | SMTP menerima email; bukan bukti email dibaca/diterima. |
| `failed` | Ditolak/gagal; perbaiki error sebelum retry terkontrol. |
| `unknown` | Hasil tidak pasti; cek provider sebelum mengirim ulang. |
| `disabled` | Kanal dinonaktifkan; periksa konfigurasi efektif. |
| `superseded` | Revisi AMS sudah tidak berlaku; jangan retry. |
| `manual` | Dialihkan ke WhatsApp manual; jangan retry API. |

| Error code | Pemeriksaan |
| --- | --- |
| `missing_token`, `provider_token_invalid` | Token efektif dan Device Profile. |
| `invalid_phone`, `provider_target_invalid` | Nomor tujuan dalam format `628...`. |
| `provider_insufficient_quota` | Kuota Fonnte. |
| `provider_device_disconnected` | Status koneksi perangkat. |
| `provider_input_invalid`, `empty_message` | Input/template pesan. |
| `provider_rejected` | Penolakan provider lain; cek riwayat Fonnte. |
| `provider_result_unknown`, `transport_result_unknown` | Hasil transport tidak pasti; jangan retry buta. |
| `worker_interrupted` | Worker terhenti; verifikasi riwayat provider. |
| `stale_notification`, `ams_revision_changed` | Hasil AMS berubah; jangan kirim pesan usang. |
| `manual_fallback_selected` | Jalur manual telah dipilih. |

#### 7. Diagnosis lengkap sekali copy-paste (read-only terhadap database)

Jalankan dari root repository. Paket ini tidak mengirim WA, tidak mengubah data, dan tidak mereset queue. Pemeriksaan device melakukan request ke Fonnte.

```bash
(
    printf '\n=== VERSION ===\n'
    git log -1 --oneline
    printf '\n=== WORKER & SCHEDULER ===\n'
    ps -axo pid,etime,command | grep -E '[a]rtisan (queue:work|queue:listen|schedule:work|schedule:run)' || true
    printf '\n=== CONFIG ===\n'
    php artisan tinker --execute='dump([
        "queue" => config("queue.default"),
        "notification_queue" => config("applicant_notifications.queue"),
        "retry_after" => config("queue.connections.database.retry_after"),
        "wa_enabled" => config("applicant_notifications.whatsapp_enabled"),
        "ams_enabled" => config("applicant_notifications.ams_whatsapp_enabled"),
        "ams_ready" => app(\App\Services\AmsWhatsAppNotifier::class)->enabled(),
        "email_enabled" => config("applicant_notifications.email_enabled"),
        "token_length" => strlen((string) config("applicant_notifications.fonnte_token")),
    ]);'
    printf '\n=== FONNTE DEVICE ===\n'
    php artisan tinker --execute='
    $r = \Illuminate\Support\Facades\Http::asForm()
        ->withHeaders(["Authorization" => config("applicant_notifications.fonnte_token")])
        ->connectTimeout(5)->timeout(15)->post("https://api.fonnte.com/device");
    dump(["http_status" => $r->status(), "status" => $r->json("status"),
        "device_status" => $r->json("device_status"), "quota" => $r->json("quota"),
        "expired" => $r->json("expired"), "reason" => $r->json("reason")]);'
    printf '\n=== OUTBOX ===\n'
    php artisan tte:notification-status --limit=10
    printf '\n=== WA EVENTS ===\n'
    php artisan tinker --execute='dump(\App\Models\ApplicantNotification::where("channel", "whatsapp")
        ->latest("id")->limit(10)->get()->map(fn($n) => [
            "id" => $n->id, "ticket_id" => $n->ticket_id,
            "event" => $n->payload["event"] ?? $n->event_type,
            "status" => $n->status, "error" => $n->error_code,
        ])->toArray());'
    printf '\n=== JOBS ===\n'
    php artisan tinker --execute='dump(\Illuminate\Support\Facades\DB::connection(config("queue.connections.database.connection"))
        ->table(config("queue.connections.database.table"))
        ->select("id", "queue", "attempts", "reserved_at", "available_at")
        ->orderBy("id")->limit(100)->get()->toArray());'
    printf '\n=== FAILED JOBS ===\n'
    php artisan queue:failed
    printf '\n=== SCHEDULE ===\n'
    php artisan schedule:list
    printf '\n=== RECENT ERRORS ===\n'
    grep -Ei 'Applicant notification not confirmed|Applicant notification queue unavailable' storage/logs/laravel*.log 2>/dev/null | tail -n 15
)
```

Sebelum membagikan output, redaksi informasi pribadi, kredensial, dan data provider sensitif. Bila tidak ada outbox baru setelah menyimpan AMS, periksa event aktual, flag AMS, checkbox `ams_action_confirmed`, riwayat manual, serta revisi AMS. Tiket simulasi tidak menghasilkan pesan nyata. Jika outbox `queued` tetapi job tidak ditemukan, periksa dispatch, koneksi database yang dipakai worker, dan recovery. Jika Fonnte menerima pesan tetapi pemohon tidak mendapatkannya, fokus pemeriksaan pada Message History Fonnte dan perangkat penerima.

#### 8. Command referensi harian

| Kebutuhan | Command |
| --- | --- |
| Worker notifikasi lokal | `composer dev:notifications` |
| Scheduler lokal | `php artisan schedule:work` |
| Sinyal restart worker | `php artisan queue:restart` (jalankan ulang worker lokal) |
| Status outbox | `php artisan tte:notification-status --limit=20` |
| Cek konfigurasi WA | `php artisan tte:notification-test whatsapp` |
| Recovery | `php artisan tte:dispatch-applicant-notifications` |
| Failed jobs | `php artisan queue:failed` |
| Jadwal | `php artisan schedule:list` |
| Log lokal | `php artisan pail` |
| Regression test | `php artisan test tests/Feature/Notifications` (database uji terisolasi) |

<!-- TTE_NOTIFICATION_RUNBOOK_END -->

### Integrasi penerimaan permohonan

Semua permohonan baru diterima melalui formulir internal `GET/POST /permohonan` (`PublicTicketController`). Integrasi webhook Zoho sudah dinonaktifkan dan `POST /api/tickets/zoho` tidak lagi didaftarkan. Pastikan tidak ada sistem eksternal yang masih mengirim permohonan ke endpoint lama. Tiket historis dengan `source = zoho` tetap dapat dibaca.

---

### Notification Management Center dan Smart Auto-Close (24 jam)

Halaman **Admin → Preset WhatsApp** kini menyediakan kategori, pencarian, editor, quick insert placeholder, validasi dan preview fiktif. Preset disimpan melalui validasi backend dan audit log existing. Perubahan tidak mengganti template database yang sudah dikustomisasi. Tanda terima permohonan tetap diatur oleh job terpisah. Uji pengiriman nyata tersedia melalui form khusus di bawah preset tersimpan (admin, konfirmasi eksplisit, pembatasan 3 permintaan per 5 menit, audit log, data fiktif). Gunakan nomor uji sendiri, bukan nomor pemohon. Alternatif uji koneksi/provider via CLI:

```bash
php artisan tte:notification-test whatsapp
php artisan tte:notification-test whatsapp --to=628XXXXXXXXXX --send
```

**Auto-close nonaktif secara default.** Setelah backup database dan migrasi, buka **Admin → Otomatisasi Layanan** (`/admin/otomatisasi`), pilih 24 jam dan peringatan 4 jam, kemudian aktifkan. Hanya tiket yang baru diambil atau dialihkan setelah pengaktifan mendapatkan deadline. Tidak ada backfill atau penutupan massal historis. Pengalihan mereset deadline berdasarkan waktu petugas baru; penonaktifan menjeda evaluasi. Pengaktifan ulang melanjutkan deadline yang sudah tersimpan. Perubahan durasi/peringatan hanya berlaku untuk enrollment berikutnya.

| Kondisi setelah deadline | Keputusan |
| --- | --- |
| Tiket Diproses terdaftar, hasil AMS dan tindakan terkonfirmasi | Selesai otomatis, hasil aktual tetap tercatat |
| Pendaftaran diproses dan tindakan terkonfirmasi | Selesai administratif, bukan bukti SE terbit |
| Belum diperiksa, hasil AMS belum tuntas atau tindakan belum dikonfirmasi | Selesai otomatis dengan hasil `auto_closed_unconfirmed` (bukan keberhasilan layanan) |
| Notifikasi pending, gagal, tidak pasti, atau Fonnte nonaktif | Tetap Selesai otomatis; notifikasi akhir mengikuti ketersediaan kanal |
| Tiket simulasi, Open, Returned, Done, atau tanpa deadline | Tidak diproses |

Konfirmasi tindakan tersimpan untuk revisi AMS yang berlaku. Perubahan revisi menghapus bukti konfirmasi tersebut. Sistem tidak menyatakan `provider_accepted` sebagai delivery. Penutupan otomatis hanya memperhatikan deadline tiket terdaftar dan status kebijakan aktif. Bukti AMS/tindakan membedakan hasil aktual dari penutupan administratif, bukan penghalang penutupan; notifikasi akhir yang nonaktif tersimpan untuk pengiriman ulang manual. Penutupan otomatis memakai transaksi, row lock, pencatatan aktivitas dan audit log dengan actor sistem (null), dan outbox existing untuk Selesai + Survei. Tombol penyelesaian manual serta aturan Pendaftaran existing tetap tersedia. Laporan memiliki filter manual/otomatis/historis (juga berlaku pada CSV); format kolom CSV tetap. Hasil administratif dan metode penutupan merupakan atribut berbeda.

```bash
# Setelah backup dan pemeriksaan migration pending (jangan migrate:fresh).
php artisan migrate:status
php artisan migrate
php artisan config:clear
php artisan view:clear
php artisan view:cache
php artisan queue:restart

# Terminal terpisah: worker harus dijalankan kembali setelah queue:restart.
composer dev:notifications
# Terminal terpisah: scheduler mengevaluasi setiap menit.
php artisan schedule:work
```

```bash
# Diagnosis read-only; dry-run hanya menilai tiket yang sudah jatuh tempo.
php artisan tte:auto-close-status
php artisan tte:auto-close-tickets --dry-run
php artisan schedule:list
php artisan tte:notification-status --limit=20
# Evaluasi nyata: dapat menutup tiket dan memasukkan pesan akhir ke antrean.
php artisan tte:auto-close-tickets
```

Pada production gunakan scheduler cron `schedule:run` setiap menit dan worker di bawah process manager. Jangan menjalankan scheduler kedua untuk deployment yang sama. Selalu uji pada database staging terisolasi dan gunakan nomor WhatsApp uji sebelum aktivasi. Scheduler yang berhenti menyebabkan penutupan tertunda sampai evaluasi berikutnya. Tidak perlu mengubah token atau `.env` khusus fitur auto-close; integrasi Fonnte tetap memerlukan konfigurasi WA/AMS existing.

```bash
php artisan test tests/Feature/Notifications
php artisan test tests/Feature/Presentation
php artisan test tests/Feature/Reporting
php artisan test
```

---

## 9. Pengujian dan pemeriksaan penerimaan

Jalankan pengujian pada **developer/CI/staging dengan database terisolasi**, bukan pada database produksi:

```bash
php artisan optimize:clear
php artisan test --compact
```

Test yang relevan untuk verifikasi perubahan penting:

```bash
php artisan test tests/Feature/Infrastructure/DatabaseAndSeedersTest.php --compact
php artisan test tests/Feature/Tickets/AmsDecisionsTest.php --compact
php artisan test tests/Feature/Tickets/AmsVerificationSequenceTest.php --compact
php artisan test tests/Feature/Tickets/ResetResendAndAdminTransferTest.php --compact
php artisan test tests/Feature/Infrastructure/EmailDirectoryIncrementalSyncTest.php --compact
php artisan test tests/Feature/Notifications/WhatsAppDeliveryTest.php --compact
php artisan test tests/Feature/Reporting/DashboardAndTicketReportsTest.php --compact
php artisan test tests/Feature/Presentation/InternalInterfaceTest.php --compact
php artisan test tests/Feature/Notifications/EmailNotificationsTest.php --compact
php artisan test tests/Feature/Surveys/SurveyWorkflowsTest.php --compact
```

Untuk memeriksa format Blade, PHP, JavaScript, CSS, dan SQL di mesin pengembangan, gunakan skrip repo. Perintah `format:check` hanya memeriksa. Jalankan `npm run format` jika ingin menerapkan perubahan, lalu tinjau `git diff`.

```bash
npm ci
npm run format:check
```

Lakukan juga pemeriksaan dependency dan lingkungan:

```bash
composer check-platform-reqs
composer audit
php artisan about
php artisan migrate:status
php artisan route:list
php artisan schedule:list
```

**Pemeriksaan antarmuka di ponsel**

Pada formulir publik dan halaman petugas yang panjang, geser sedikit sebelum mencapai bagian bawah. Tombol **Ke Atas** muncul saat posisi gulir meninggalkan bagian atas halaman dan tersembunyi lagi setelah kembali ke atas. Uji juga saat memutar ponsel serta saat menggunakan tombol Kembali di browser.

Untuk mengevaluasi performa produksi, periksa persentil ke-75 pada ponsel dan desktop secara terpisah. Targetnya LCP ≤ 2,5 detik, CLS ≤ 0,1, dan INP ≤ 200 ms. Uji interaksi seperti mengisi formulir, memilih hasil AMS, dan menyisipkan placeholder pada preset. [Panduan Core Web Vitals](https://web.dev/articles/vitals)

**Minimal UAT proses bisnis:**

1. Buat permohonan Pendaftaran dengan akun AMS belum aktivasi. Pastikan **Notifikasi 4** muncul.
2. Buka WA Web tanpa mengonfirmasi: tiket tetap `In Progress`.
3. Pilih **Konfirmasi WA & Selesaikan Administrasi**. Pastikan tiket `Done`, `service_outcome = registration_processed`, tanpa klaim SE terbit.
4. Pastikan Notifikasi **Selesai + Survei** tersedia, signed URL valid, dan survei hanya bisa diisi sekali.
5. Uji Reset Passphrase/Pembaruan dengan kombinasi akun belum aktivasi, WA belum verified, SE belum terbit, expired, revoked, dan active. Khusus riwayat aktivasi/set passphrase yang setelah pemeriksaan ulang menjadi **WA verified + SE active**, pastikan langsung **Tandai Selesai**, tanpa notifikasi Reset/Pembaruan antara.
6. Uji koreksi layanan hingga status `Returned`; pastikan tidak dihitung sebagai `Done` atau dikirimi survei.
7. Uji pembatasan akses: admin tidak dapat memproses tiket, verifikator kedua tidak bisa mengambil alih tiket milik petugas lain.
8. Alihkan tiket **Diproses** ke verifikator lain. Pastikan pemilik lama kehilangan akses penanganan, pemilik baru dapat melanjutkan, dan alasan pengalihan tercatat.
9. Uji keempat jenis tautan dengan tiga alasan kirim ulang. Pastikan pengiriman pertama hanya mengikuti alur Pemeriksaan AMS dan konfirmasi WA setiap kirim ulang dicatat tersendiri.
10. Ubah hasil AMS dari **Sudah Terbit** menjadi **Belum Terbit**. Pastikan pilihan masa berlaku hilang dan status lama tidak tersimpan kembali.
11. Bandingkan rincian admin dengan CSV untuk kombinasi filter yang sama, termasuk UPTD dan status **Perlu Pengajuan Ulang**.

## 10. Operasional, keamanan, dan backup

### Pengamanan dasar

- `APP_ENV=production` dan **`APP_DEBUG=false`** pada server yang dapat diakses pihak lain.
- Wajib HTTPS; konfigurasikan cookie session secure dan document root `public/`.
- Jangan commit `.env`, JSON service account, backup database, dump log yang mengandung identitas, atau file tanda tangan.
- Atur hak akses minimum untuk akun PHP-FPM, database, `storage/`, dan `bootstrap/cache/`.
- Pantau log Laravel, web server, storage, disk, SMTP, dan kegagalan scheduler.
- Terapkan kontrol akses dan retensi data sesuai keputusan pengelola layanan dan kebijakan instansi.
- **`APP_KEY` adalah rahasia kritis.** Kunci ini digunakan dalam enkripsi data NIK/email dan mekanisme aplikasi lain, termasuk penandatanganan URL. Bila pernah terungkap, rencanakan rotasi **beserta migrasi data terenkripsi dan evaluasi hash pencarian**, bukan sekadar menimpa nilainya.

### Backup

Minimal backup terjadwal mencakup:

1. **Database:** SQLite atau database server yang digunakan, termasuk tabel tiket, pengguna, aktivitas, notifikasi, dan survei.
2. **File privat:** terutama `storage/app/private/signatures/`.
3. **Rahasia dan konfigurasi:** `.env`, `APP_KEY`, kredensial service account (disimpan dengan pembatasan akses/backup terenkripsi).
4. **Catatan versi:** commit/tag Git dan prosedur pemulihan deployment.

Untuk SQLite, gunakan mekanisme backup yang konsisten, misalnya `.backup` dari utilitas `sqlite3` (bukan sekadar menyalin file yang sedang aktif tanpa memahami jurnalnya):

```bash
# Contoh, setelah menentukan lokasi backup aman di luar web root:
sqlite3 database/database.sqlite ".backup '/LOKASI-BACKUP-AMAN/tte-ticketing.sqlite'"
```

Uji **restore** pada lingkungan terpisah, termasuk akses terhadap data terenkripsi dengan kunci yang benar. Jangan menyimpan backup di direktori `public/`.

### Release dan rollback

Gunakan commit/tag yang telah diuji; jalankan deployment secara terkontrol. Saat rollback, pertimbangkan **kesesuaian source dengan skema database**, bukan hanya melakukan `git checkout`. Database existing tidak boleh di-reset untuk mengatasi error tampilan atau seeder.

## 11. Troubleshooting

| Gejala | Penyebab yang umum | Pemeriksaan/tindakan aman |
| --- | --- | --- |
| `attempt to write a readonly database` | PHP-FPM tidak dapat menulis SQLite atau folder `database/` | Periksa owner, izin file dan folder, filesystem, disk penuh, jurnal SQLite; gunakan user PHP-FPM yang benar |
| `Baseline memerlukan minimal satu admin dan satu verifikator` | Role belum ada dan provisioning belum dilakukan | Jalankan **seeder interaktif** pada terminal SSH/aaPanel, bukan `--no-interaction`; tidak perlu `TTE_BASELINE_*` di `.env` |
| Seeder tidak meminta password | Akun dengan role tersebut sudah tersedia; atau terminal tidak interaktif | Periksa jumlah akun dan gunakan terminal interaktif jika belum ada |
| `500 Internal Server Error` | `.env`, kunci, cache, dependency, permission, database | Periksa `storage/logs/laravel.log`; jangan mengaktifkan `APP_DEBUG=true` di server publik |
| Halaman 404 / seluruh URL bermasalah | Web root/rewrite salah | Pastikan document root `public/`; periksa konfigurasi Nginx/Apache |
| NIK/NIP tidak ditemukan | Direktori belum sinkron, data tidak cocok, atau email dinas kosong | Jalankan `tte:sync-email-directory`, cek header/range dan umur sinkronisasi |
| Google Sheet gagal dibaca | Path JSON masih menunjuk laptop, sheet belum dibagikan, izin Google API | Gunakan path **Linux server** yang dapat dibaca PHP; service account sebagai Viewer |
| Reset password tidak terkirim | `MAIL_MAILER=log` atau SMTP gagal | Uji SMTP dari staging, cek email pengirim dan log |
| Tombol **Saya Sudah Mengirim Pesan** tidak muncul | URL WhatsApp belum dibuka lewat alur aplikasi atau halaman belum memuat ulang | Gunakan tombol WhatsApp dari tiket (di mobile pilih **Buka Aplikasi WhatsApp**), kembali/refresh halaman, lalu cek `opened_at` jika perlu |
| Survei 404 / 429 | Tiket belum `Done`, signed URL tidak valid/kedaluwarsa, atau rate limit | Periksa status tiket, URL/domain/`APP_KEY`, dan header `Retry-After` |
| Test gagal pada source production | Perubahan source/test atau environment tidak sinkron | Jalankan pada staging/CI terisolasi; **jangan** menjalankan `migrate:fresh` di production |

Untuk diagnosis dasar di server:

```bash
php artisan about
php artisan migrate:status
php artisan schedule:list
tail -n 80 storage/logs/laravel.log
```

**Jangan mengunggah log mentah yang memuat `APP_KEY`, token, cookie, data pribadi, atau kredensial.**

## 12. Rute dan struktur proyek

### Rute utama

| URL | Fungsi | Akses |
| --- | --- | --- |
| `/permohonan` | Formulir permohonan | Publik |
| `/permohonan/cek-nik` | Pencarian direktori NIK/NIP (POST) | Publik, dibatasi rate limit |
| `/permohonan/berhasil` | Konfirmasi pengajuan | Session pemohon |
| `/tracking` | Nomor tiket + identitas pemohon | Publik, POST dibatasi rate limit |
| `/pimpinan/dashboard` | Statistik layanan dan performa verifikator | Pimpinan |
| `/profile` | Profil dan password sendiri | Admin, verifikator, pimpinan |
| `/login` | Login petugas | Publik |
| `/tickets` | Antrean dan filter tiket | Verifikator |
| `/tickets/{ticket}` | Detail, pemeriksaan AMS, WhatsApp, workflow | Verifikator yang berhak |
| `/tickets/{ticket}/ams-links` | Catat kirim ulang tautan AMS (POST) | Verifikator pemilik tiket Diproses/Selesai |
| `/admin` | Statistik layanan | Admin |
| `/admin/pengalihan-tiket` | Pilih tiket aktif dan verifikator pengganti | Admin |
| `/admin/verifiers` | Manajemen verifikator | Admin |
| `/admin/laporan-tiket` | Laporan dan filter periode | Admin |
| `/admin/laporan-tiket/csv` | Ekspor seluruh hasil filter | Admin |
| `/admin/wa-templates` | Preset notifikasi | Admin |
| `/admin/survei` | Hasil survei | Admin |
| `/survei/{ticket}` | Survei melalui signed URL | Pemegang tautan sah, tiket `Done` |
| `/up` | Health check framework | Sesuai akses server |

### Struktur penting

```text
app/
  Console/Commands/SyncEmailDirectory.php
  Http/Controllers/
    PublicTicketController.php
    TicketController.php
    TicketResetResendController.php
    AdminTicketTransferController.php
    PublicSurveyController.php
    AdminController.php
    AdminTicketReportController.php
    VerifierManagementController.php
    WaTemplateController.php
  Models/
  Services/
    EmailDirectoryService.php
    EmailDirectorySync.php
    GoogleSheetDirectoryReader.php
    WhatsAppMessage.php
config/
  app.php
  database.php
  email_directory.php
  filesystems.php
  tte.php          # membaca VERSION dan konfigurasi inbox notifikasi
database/
  migrations/
  seeders/
    DatabaseSeeder.php
    TteBaselineSeeder.php
    WaTemplatePresetsSeeder.php
public/
  css/
  js/
resources/views/
  layouts/footer.blade.php
  public/
  tickets/
  admin/
routes/
  web.php
  console.php
tests/Feature/
```

---

## 13. Dokumentasi operasional yang dipertahankan

Panduan operasional dan pengembangan tersedia di folder [docs](docs).

| Berkas | Kegunaan |
| --- | --- |
| [`PANDUAN-EMAIL-SMTP-DAN-RESET.md`](docs/PANDUAN-EMAIL-SMTP-DAN-RESET.md) | Setup SMTP, mailbox tiket baru, queue, reset password dan smoke test |
| [`CONTOH-DIREKTORI-EMAIL-TEST.csv`](docs/CONTOH-DIREKTORI-EMAIL-TEST.csv) | Contoh data **sintetis** untuk menguji impor direktori, bukan data pegawai nyata |
| [Kebijakan versi dan rilis](docs/VERSIONING.md) | Penomoran rilis, tag Git dan catatan deployment |
| [Standar format source](docs/CODE-FORMATTING.md) | Perintah Prettier untuk Blade, PHP, JS dan CSS |
| [Instalasi database baru](docs/FRESH-INSTALL-DATABASE.md) | Provisioning akun awal dan penggunaan seeder |
| [Uji antrean dan dashboard](docs/TTE-UX-V613-UAT.md) | Skenario penerimaan antarmuka |
| [Panduan preset dan inisial](docs/WA-PRESET-INISIAL-V615.md) | Pengaturan tanda tangan pesan WhatsApp |
| [Permohonan ganda dan koreksi email](docs/PATCH-V61-PERMOHONAN-GANDA-EMAIL-AMS.md) | Panduan perubahan untuk penanganan tiket aktif dan email AMS |
