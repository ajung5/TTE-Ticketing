# Catatan Perubahan TTE-Ticketing

Format ini memisahkan **versi rilis aplikasi** dari **identitas perubahan**. Nomor
`VERSION` hanya naik saat sebuah rilis disetujui; perubahan pada branch `main`
tidak dengan sendirinya menjadi rilis production.

## [Unreleased]

### Ditambahkan
- Empat halaman panduan publik responsif untuk penerbitan, reset passphrase, pembaruan dan verifikasi WhatsApp, dengan gambar dari juknis atau ilustrasi berlabel.
- Tautan panduan otomatis sesuai event WA (termasuk kirim ulang, koreksi layanan dan tanda terima); SE belum terbit langsung menuju set passphrase. Notifikasi selesai tetap menyertakan survei, dengan panduan lanjutan hanya jika hasil aktual masih sebatas pendaftaran diproses.
- Tautan memakai `APP_URL`, tanpa data pribadi pada URL. Preset yang sudah dikustomisasi, bukti notifikasi dan payload outbox historis tetap dipertahankan. Tidak ada migration atau perubahan paket Fonnte.

### Diubah
- Auto-close berbasis deadline untuk semua tiket Diproses terdaftar, tanpa menunggu konfirmasi tindakan, hasil AMS, atau status Fonnte. Tiket belum terkonfirmasi dicatat sebagai penutupan administratif terpisah, dengan notifikasi akhir netral, referensi panduan, dan survei; aturan penyelesaian manual tetap. Kanal nonaktif menyimpan notifikasi akhir berstatus disabled.
- Redesign card Pemeriksaan AMS: pilihan status Verified, Belum daftar, dan New pada Pendaftaran, pilihan sejajar dan responsif, ringkasan tindak lanjut, catatan, serta tombol Reset/Simpan yang lebih jelas. Nilai status, validasi server, dan mekanisme notifikasi tetap dipertahankan.

### Diperbaiki
- Status AMS untuk seluruh jenis layanan sekarang sama: Sudah Aktivasi, NEW, Belum Daftar. Validasi, tindak lanjut, notifikasi dan ringkasan laporan membedakan akun NEW dari akun belum pernah didaftarkan. Data historis `not_activated` tetap tersedia dan tidak dipetakan otomatis.
- Pendaftaran: pemeriksaan ulang Belum Daftar menjadi akun aktif, WA terverifikasi, dan SE aktif pada tiket yang sama mengaktifkan Tandai Selesai; hasil aktual tercatat sebagai SE berhasil diterbitkan tanpa mewajibkan Notifikasi 4.
- Pendaftaran: bedakan akun belum terdaftar dari akun sudah terdaftar berstatus NEW di AMS BSrE.
- Akun NEW menggunakan notifikasi Aktivasi Akun Diperlukan; alur manual tidak mengklaim pendaftaran ulang atau menutup layanan sebelum hasil aktual dikonfirmasi. Penutupan deadline otomatis tetap berlaku sebagai penutupan administratif.
- Pemeriksaan ulang pada tiket yang sama dapat menyelesaikan layanan saat WA terverifikasi dan SE aktif.
- Statistik akun belum aktivasi mencakup status NEW. Tidak memerlukan migration atau perubahan template tersimpan.

## [1.12.4] - 2026-12-11

### Ditambahkan
- Perubahan password pimpinan oleh admin, opsional dan wajib dikonfirmasi jika diisi.
- Invalidasi token reset, remember token dan sesi database saat password berubah; audit log serta regression test.

### Kompatibilitas
- Password lama tetap jika kolom kosong; role, alur tiket, skema dan dependensi tidak berubah.

## [1.12.3] - 2026-12-11

### Ditambahkan
- Edit profil pimpinan khusus admin melalui modal: nama, email, inisial, validasi unik dan audit log.
- Pengamanan perubahan email dengan invalidasi token reset dan remember token, serta sesi database apabila digunakan.
- Regression test perubahan profil dan batas otorisasi.

### Kompatibilitas
- Tidak mengubah password, role, alur tiket, migration atau dependensi.

## [1.12.2] - 2026-12-11

### Diperbaiki
- Pilihan jumlah baris Rincian Tiket Masuk memuat ulang tabel otomatis, tanpa tombol Terapkan saat JavaScript aktif. Filter dipertahankan dan halaman kembali ke awal.
- Tidak mengubah ekspor CSV, filter lainnya, atau alur tiket.

## [1.12.1] - 2026-12-11

**Preset & Report Refinement**

### Diubah
- Accordion grup preset WhatsApp membuka hanya satu grup; editor, pencarian, kategori, dan draft dipertahankan.
- Form uji pengiriman memiliki padding, peringatan, dan checkbox sejajar.
- Tabel rincian tiket mendukung 10/20/50/100 baris per halaman, indikator rentang, serta filter yang tetap berlaku saat pagination.

### Kompatibilitas
- Ekspor CSV tetap mencakup semua data sesuai filter; tidak mengubah logika pengiriman pesan, workflow tiket, skema atau dependensi.

## [1.12.0] - 2026-12-11

**Survey Export & Layout Refinement**

### Ditambahkan
- Ekspor CSV seluruh respons survei, khusus Admin, POST/CSRF, rate limit dan audit log; UTF-8 BOM serta proteksi formula spreadsheet.
- Regression test ekspor, otorisasi, dan perapian Statistik Layanan.

### Diubah
- Jarak kartu Dashboard, Statistik Layanan dan Hasil Survei konsisten.
- Tombol pengalihan tiket memiliki jarak dari tabel verifikator.
- Card Pusat Pengaturan dihapus dari Statistik Layanan; menu pengaturan tetap tersedia.

### Kompatibilitas
- Tanpa migration, dependensi atau perubahan alur tiket.

## [1.11.0] - 2026-12-11

**Admin Dashboard & Statistics**

### Ditambahkan
- Dashboard Admin terpisah dengan KPI harian, grafik tiket masuk/selesai 7/30 hari WIB, distribusi status, dan tautan antrean perhatian.
- Regression test untuk otorisasi, pemisahan kesehatan sistem, dan batas tanggal grafik WIB.

### Diubah
- Statistik Layanan berfokus pada analisis periode, AMS, jenis layanan/hasil aktual, dan verifikator.
- Kesehatan sistem berada di Monitoring & Audit Center; tab aktif light mode menggunakan teks putih.
- Admin diarahkan ke Dashboard baru; rute Statistik Layanan lama dipertahankan.

### Kompatibilitas
- Tanpa migration, CDN, dependensi baru, atau perubahan workflow tiket.

## [1.10.0] - 2026-12-10

**Monitoring & Audit Center**

### Ditambahkan
- Menu Monitoring Sistem Admin dengan tujuh tab, filter dan pagination, pencarian Request ID, snapshot error/tren, modal detail dan copy ID.
- Metadata audit sistem/aktivitas tiket, outbox notifikasi, kesehatan direktori, queue database dan failed jobs.
- Log JSON terpisah untuk eksekusi sinkronisasi dan kategori kegagalan login (tanpa identitas/payload); riwayat dimulai sejak instalasi.
- Ekspor CSV metadata terbatas, POST/CSRF, rate limit dan audit event.
- Dokumentasi dan regression test untuk otorisasi, pencarian, privasi, ekspor, dan seluruh tab.

### Kompatibilitas
- Memakai struktur tabel/log yang sudah tersedia; tidak ada migration atau dependensi baru.
- Retensi 14 file harian dan bounded snapshot, bukan total trafik. HTTP 404/422 yang tidak dicatat oleh kebijakan v1.9.0 tetap tidak tersedia di Error Log.
- Tidak ada penghapusan log, retry job, perubahan proses bisnis, pengiriman pesan, commit, tag, atau deployment otomatis. Lakukan UAT dan regression test sebelum rilis production.

## [1.9.0] - 2026-12-10

**Friendly Error Handling & Observability**

### Ditambahkan
- Template error global responsive dengan palet light/dark dan bahasa kasual-profesional, termasuk 13 status HTTP; kode error dan UUID referensi dapat disalin.
- Middleware diagnostik request, kode error kontekstual dan header X-Request-ID/X-Error-Code; metadata tambahan pada JSON error.
- Log JSON rotasi harian untuk error penting (tanpa body, URL, query string atau data sensitif di channel baru).
- Halaman statis reverse proxy 502/504 dan panduan NGINX/Wazuh opsional.
- Regression test untuk error HTML/JSON, privasi, validasi, status dan header protokol.

### Kompatibilitas
- Pertahankan redirect login/validasi, tracking 422, survei 429 dan kontrak respons direktori email; tidak mengubah proses bisnis, skema database, UI permohonan atau dependensi aplikasi.
- Metadata rilis bukan bukti kelulusan test/UAT/deployment. Tidak melakukan commit, tag, migration, reload NGINX atau deploy otomatis.

## [1.8.0] - 2026-12-10

**Warm Olive UI/UX & Viewport Update**

### Perubahan
- Design system Warm Olive/Earth Tone dari Asetra: sidebar, navigasi terkelompok, breadcrumb, kartu KPI, status semantik, filter, tombol dan permukaan formulir.
- Header dan footer tetap di viewport pada workspace internal dan halaman publik/login; konten digulir dalam pane tersendiri. Sidebar mempunyai scroll independen hanya jika menu melebihi tinggi layar.
- Perbaiki kontras light mode untuk teks, label, card, badge, input, tabel dan status. Dark mode menggunakan palet navy/indigo; login dan CAPTCHA tetap dark sesuai kebijakan sebelumnya.
- Penyesuaian responsif untuk pencarian/filter, detail pemohon pada mobile, tombol kembali ke atas, dan print layout.
- Pertahankan route, role, self-claim, pengalihan tiket, pemeriksaan AMS, notifikasi Fonnte, otomatisasi, survei, validasi dan keamanan yang sudah ada.

### Kompatibilitas
- Baseline source: `0fe22f0d14d27d6d3e2bef1f6c7cb302528888c1` (v1.7.0).
- Tidak menambah migration, dependensi, atau variabel lingkungan. Migration yang masih pending dari rilis sebelumnya tetap harus ditangani.
- Jalankan `php artisan optimize:clear`, `php artisan view:cache` dan regression test pada database testing terisolasi; lakukan UAT desktop/mobile kedua tema sebelum deployment.
- Metadata versi bukan bukti UAT atau deployment. Tidak membuat tag atau commit otomatis.

## [1.7.0] - 2026-12-04

**Notification & Service Automation Update**

### Fitur

- **FEAT-20261204-001 — Notifikasi AMS via Fonnte.** Integrasi outbox untuk hasil AMS, konfirmasi tindakan Reset/Pembaruan/Pendaftaran, kirim ulang tautan serta Selesai + Survei. Mempertahankan fallback manual dan mencegah duplikasi berdasarkan revisi/event. (`ba8e948e`, `bdff2475`)
- **FEAT-20261204-002 — Observabilitas pengiriman.** Metadata provider dan command `tte:notification-status`, diagnosis konfigurasi, monitoring worker dan recovery antrean. Penerimaan API tidak disamakan dengan delivery. (`f9ef5f92`, `80668144`)
- **FEAT-20261204-003 — Notification Management Center.** Navigasi kategori, pencarian, editor preset, quick insert placeholder, preview dan pengujian preset tersimpan dengan data fiktif; pengiriman uji dibatasi, membutuhkan konfirmasi admin dan dicatat dalam audit log. (`2b76ccb4`)
- **FEAT-20261204-004 — Smart Auto-Close.** Pengaturan admin, deadline awal 24 jam, peringatan, validasi kelayakan berdasarkan AMS dan notifikasi, scheduler, audit trail sistem, penutupan administratif yang terpisah dari penerbitan SE, serta monitoring dan filter laporan metode penutupan. Nonaktif secara default; tidak mendaftarkan tiket historis secara massal. (`2b76ccb4`)

### Perbaikan

- **FIX-20261204-001 — Filtering status SE.** Issued/Aktif diarahkan ke Reset Passphrase; Expired/Revoke ke Pembaruan. Masa berlaku ditampilkan pada warning; pilihan divalidasi kembali di backend berdasarkan direktori. Issued yang melewati masa berlaku diperlakukan sebagai Expired. Aturan pemeriksaan AMS petugas tetap berlaku. (`99579cd9`)
- **FIX-20261204-002 — Blade dan assertion tema.** Perapihan blok PHP di Blade serta assertion HTML yang toleran terhadap pemformatan. (`56837c40`, `acd76bb0`, `c49a5505`)

### Dokumentasi, deployment, dan kompatibilitas

- README memuat command Fonnte, worker, scheduler, database, diagnosis, recovery serta prosedur pengaktifan auto-close.
- Rilis ini mencakup perubahan skema dari integrasi outbox/AMS dan auto-close: periksa migration pending sebelum deployment; pertahankan APP_KEY, data existing, konfigurasi dan preset yang dikustomisasi.
- Siapkan rilis dari baseline source `99579cd9`; penerapan metadata versi ini tidak membuat tag, tidak melakukan deployment, dan bukan bukti bahwa regression test atau UAT telah lulus.

### Pembaruan akun dan formulir

- Lacak Tiket dipindahkan ke baris atas sebelum kop instansi, sejajar sakelar tema.
- Himbauan akses email dinas menjadi panel buka-tutup kuning dengan arahan pembuatan akun bagi pemohon yang belum memiliki email.

- Kontrol tema, profil, dan logout dipindahkan ke kanan atas untuk seluruh role internal, termasuk mobile.
- Profil/password dibuka dan disimpan dalam modal dengan validasi, pembaruan identitas header, serta sinkronisasi token CSRF setelah regenerasi sesi.
- Logout memakai modal konfirmasi; tombol Batal dan Escape mempertahankan sesi.

- Admin dapat menambahkan akun pimpinan melalui menu Akun Pimpinan, dengan validasi password/email, role tetap, dan audit log.
- Checkbox persetujuan terkunci sampai akhir isi S&K terlihat, termasuk ketika formulir baru muncul setelah pencarian NIK/NIP.
- Naskah S&K diperluas menjadi 10 bagian sesuai naskah pengelola; kontak PDP memakai diskominfo@subang.go.id.
- Toggle sidebar dipindahkan ke sebelah nama aplikasi; tracking publik dibuat menonjol dan responsif.

## [1.6.0] - 2026-12-04

### Fitur

- Role pimpinan dengan akses backend terbatas ke dashboard dan profil; filter statistik WIB harian/mingguan/bulanan/tahunan/custom serta performa verifikator.
- Tanda terima otomatis pemohon melalui Fonnte dan SMTP existing, outbox transaksi, queue setelah commit, recovery scheduler, status penerimaan penyedia dan retry terbatas.
- Tracking publik menggunakan nomor tiket dan identitas yang cocok; NIP/NIK berbasis direktori, throttle, no-store, tanpa paparan data pemohon lengkap.
- Tab verifikator dan grid AMS ringkas; field NIP tambahan dihapus, ketentuan bisa digulir.
- Perintah pembuatan pimpinan, pemeriksaan konfigurasi/pesan uji, dan panduan konfigurasi/deployment.

### Validasi dan kompatibilitas

- Tidak mengubah APP_KEY/SMTP existing, tidak mengirim ke tiket lama atau simulasi, serta mempertahankan konfirmasi tindakan AMS manual.
- Pengujian role, periode lintas hari WIB, tracking, rollback outbox, duplikasi, kegagalan penyedia dan SMTP; lingkungan tes mematikan integrasi nyata.
- README diselaraskan dari 1.4.0 ke VERSION 1.6.0. Baseline VERSION sebelumnya 1.5.3; bagian histori yang belum didokumentasikan tidak direkonstruksi tanpa bukti.

## Perubahan existing yang sudah tercakup dalam baseline 1.5.3

### Perbaikan

- **FIX-20261203-001 — Branding login dan pemilih tema.** Hierarki nama Pemkab dan Diskominfo mengikuti proporsi kop surat. Tombol tema hanya menampilkan ikon bulan atau matahari sesuai tema aktif, tetap dapat diakses dengan keyboard dan tidak tampil pada login. Perubahan tema dari tab lain tidak mengubah login yang dikunci gelap.
- **FIX-20261203-002 — Sakelar tema.** Kembalikan sakelar di sebelah ikon bulan atau matahari tanpa label visual; keduanya tetap satu kontrol aksesibel. Login tetap gelap tanpa sakelar.

## [1.4.0] - 2026-11-21

### Fitur

- **FEAT-20261121-001 — Tabel pengalihan tiket aktif.** Admin dapat memilih **Alihkan** atau **Salin nomor** pada setiap baris. Daftar mempertahankan pencarian, filter verifikator dan halaman yang masih tersedia setelah pengalihan. (`66d0d1d`)
- **FEAT-20261121-002 — Salin data pemohon.** Verifikator dapat menyalin email dinas yang digunakan pada tiket dan nomor WhatsApp. Ikon salin NIK lengkap hanya tampil bagi pemegang tiket. Pada layar hingga 860 piksel, kartu informasi pemohon tampil sebelum tindakan dan ringkasan AMS. (`5ca710b`)

### Perbaikan

- **FIX-20261121-004 — Navigasi.** Laporan Tiket dan Hasil Survei memiliki breadcrumb menuju dashboard admin. Tautan kembali ke dashboard, antrean dan login menggunakan gaya tombol aplikasi. (`fee2484`)
- **FIX-20261121-005 — Keluar Sistem di HP.** Nama akun mendapat baris sendiri sehingga tombol profil dan keluar tetap terjangkau. Pada layar mendatar yang pendek, menu dapat digulir hingga tombol keluar. (`e357ba9`)

## [1.3.0] - 2026-11-21

### Perbaikan 21 November 2026

- Menghapus sembilan salinan sumber dari cadangan patch AMS v16 dan memperbarui panduan upgrade mengenai preset WhatsApp pada database production.

- **FIX-20261121-003 — Navigasi dan performa halaman.** Tombol Ke Atas tersedia setelah guliran pertama di ponsel. Formulir memakai logo WebP, halaman memuat CSS khusus melalui head, dan editor preset menampilkan daftar placeholder lengkap saat dibuka. Dashboard dan antrean juga membutuhkan lebih sedikit kueri untuk menghitung status tiket.

- **FIX-20261121-002 — Kanal tautan kirim ulang.** Preset verifikasi nomor WA mengarahkan pemohon ke chat WhatsApp dari BSrE. Preset aktivasi dan pembaruan menyebut email dinas, seperti preset reset passphrase. Seeder memperbarui teks bawaan lama dan mempertahankan suntingan admin.

### Pengiriman tautan AMS

- **FIX-20261121-001 — Kirim ulang tautan AMS.** Pengiriman pertama mengikuti Pemeriksaan AMS dan Notifikasi Sesuai AMS. Panel kirim ulang menerima tiga alasan: tautan belum diterima, kedaluwarsa, atau tidak dapat dibuka. Catatan pengiriman pertama yang sudah tersimpan tetap dapat dibaca sebagai arsip.
- **FEAT-20261120-003 — Pengiriman tautan AMS.** Fitur awal mencakup pencatatan pengiriman pertama dan pengiriman ulang tautan aktivasi akun, pembaruan sertifikat, verifikasi nomor WhatsApp, serta reset passphrase. Riwayat lama dan preset reset kustom tetap tersedia.

## [1.2.0] - 2026-11-20

### Pengembangan layanan

- **FEAT-20261120-001 — Kirim ulang link Reset Passphrase.** Verifikator
  melakukan pengiriman ulang resmi melalui AMS BSrE, kemudian mencatat
  percobaan per tiket dan menyiapkan notifikasi WhatsApp. Pengiriman
  tidak diklaim sebagai bukti bahwa email diterima.
- **FEAT-20261120-002 — Pengalihan tiket aktif oleh admin.** Admin dapat
  mengalihkan penanggung jawab tiket berstatus Diproses kepada verifikator
  aktif, dengan alasan wajib, audit trail, dan tanpa mengubah nomor tiket.
- **SEC-20261120-001 — Kontrol tindak lanjut.** Otorisasi berbasis kepemilikan,
  pencatatan per percobaan, pembatasan permintaan, serta konfirmasi WA manual.

## [1.1.0] - 2026-11-12

### Fitur (feat)
- **FEAT-20261112-001 — Sinkronisasi direktori email inkremental.** Pembacaan
  Google Sheets setiap 5 menit; record yang identik tidak ditulis ulang;
  checkpoint keberhasilan dan proteksi penghapusan massal.

### Perbaikan (fix)
- **FIX-20261112-001 — Data uji rollback sinkronisasi.** Memakai alamat email
  valid agar test benar-benar mencapai pemeriksaan penghapusan massal.

### Pemeliharaan (chore)
- **CHORE-20261112-001 — Standarisasi versioning.** File `VERSION` sebagai satu
  sumber versi rilis, pembeda ID fitur/perbaikan, dan prosedur rilis formal.

## Informasi baseline

Tanggal v1.1.0 hingga v1.3.0 mengikuti commit yang memperbarui `VERSION`. Riwayat deployment dicatat terpisah.

- Versi yang *dikonfigurasi* sebelum standarisasi: `1.0.0` (sebelumnya default
  pada `config/tte.php`, dan bisa ditimpa lewat `.env`).
- **Jangan anggap `1.0.0` sudah dirilis secara resmi hanya karena tertera di
  footer.** Rilis yang sah perlu tag Git, hasil test, dan catatan deployment.
- Label paket kerja sebelumnya (misal `v6.20` / `v6.20.1`) adalah **nomor paket
  implementasi**, bukan nomor aplikasi rilis.

Panduan lengkap: [`docs/VERSIONING.md`](docs/VERSIONING.md).
