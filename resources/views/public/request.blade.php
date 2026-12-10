@extends ('layouts.app')
@section ('title', 'Permohonan Layanan TTE')
@push ('page-styles')
    <link rel="stylesheet" href="{{ \App\Support\VersionedAsset::url('css/tte-request.css') }}" />
@endpush
@section ('content')
    <div class="public-request-wrap public-request-v5">
        <header class="public-header" aria-label="Identitas instansi">
            <div class="official-letterhead">
                <div class="official-letterhead__logo">
                    <picture>
                        <source
                            type="image/webp"
                            srcset="{{ \App\Support\VersionedAsset::url('images/lambang-kabupaten-subang.webp') }}" />
                        <img
                            src="{{ asset('images/lambang-kabupaten-subang.png') }}"
                            alt="Lambang Kabupaten Subang"
                            width="92"
                            height="108"
                            fetchpriority="high" />
                    </picture>
                </div>
                <div class="official-letterhead__text">
                    <div class="official-letterhead__government">
                        PEMERINTAH DAERAH KABUPATEN SUBANG
                    </div>
                    <div class="official-letterhead__agency">DINAS KOMUNIKASI DAN INFORMATIKA</div>
                    <div class="official-letterhead__address">
                        Jalan Mayjen Soetoyo Nomor 46, Subang, Jawa Barat 41211
                    </div>
                    <div class="official-letterhead__contact">
                        Telepon (0260) 411318, Faksimile (0260) 411318
                    </div>
                </div>
            </div>
            <div class="official-letterhead__rule" aria-hidden="true"></div>
        </header>

        <div class="public-title-block">
            <h1>Form Permohonan Layanan TTE</h1>
            <p>Lengkapi data berikut untuk mengajukan layanan Tanda Tangan Elektronik.</p>
        </div>

        <div class="public-layout">
            <section class="card public-form-card">
                <form
                    method="post"
                    action="{{ route('public.submit') }}"
                    id="tte-public-form"
                    class="stack"
                    data-lookup-url="{{ route('public.lookup-nik') }}">
                    @csrf
                    <input
                        type="hidden"
                        name="submission_token"
                        value="{{ (string) \Illuminate\Support\Str::uuid() }}" />
                    <input type="hidden" name="signature_data" id="signature_data" value="" />
                    <div class="honeypot" aria-hidden="true">
                        <label for="website">Biarkan kosong</label><input id="website" name="website" tabindex="-1" autocomplete="off" />
                    </div>

                    @php
                        $emailAdminContactUrl = config('email_directory.admin_contact_url');
                        $emailAdminContactPhone = config('email_directory.admin_contact_phone');
                        $hasEmailAdminWhatsApp =
                            is_string($emailAdminContactUrl) && str_starts_with($emailAdminContactUrl, 'https://wa.me/');
                    @endphp
                    <details class="request-email-access-notice" id="email-access-notice">
                        <summary class="request-email-access-notice__toggle">
                            <span class="request-email-access-notice__icon" aria-hidden="true">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                            </span>
                            <span class="request-email-access-notice__heading">
                                <strong>HARAP BACA TERLEBIH DAHULU</strong>
                                <span id="email-access-notice-title">Pastikan Email Dinas Dapat Diakses</span>
                                <small>Klik untuk membuka atau menutup petunjuk.</small>
                            </span>
                            <svg class="request-email-access-notice__chevron" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 9 7 7 7-7" /></svg>
                        </summary>
                        <div class="request-email-access-notice__body">
                            <p>Sebelum mengajukan layanan <strong>Reset Passphrase, Pembaruan, atau Penerbitan Sertifikat Elektronik</strong>, pastikan Anda dapat login dan mengakses kotak masuk email kedinasan pribadi melalui <a href="https://mail.subang.go.id" target="_blank" rel="noopener noreferrer">mail.subang.go.id</a>.</p>
                            <p><strong>Belum memiliki email dinas?</strong> Silakan hubungi <strong>Pengelola Email Dinas Kabupaten Subang</strong> untuk bantuan pembuatan akun. Jika lupa username, atau lupa password, hubungi pengelola melalui kontak yang sama:</p>
                            @if ($hasEmailAdminWhatsApp && is_string($emailAdminContactPhone) && $emailAdminContactPhone !== '')
                                <p class="request-email-access-notice__phone">
                                    <svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5 9 9 0 0 1-4-.9L3 21l1.9-5.5a9 9 0 0 1-.9-4A8.5 8.5 0 0 1 12.5 3h.5a8.5 8.5 0 0 1 8 8v.5Z" />
                                    </svg>
                                    <span>WhatsApp: <a href="{{ $emailAdminContactUrl }}" target="_blank" rel="noopener noreferrer">{{ $emailAdminContactPhone }}</a></span>
                                </p>
                            @elseif ($hasEmailAdminWhatsApp)
                                <p class="request-email-access-notice__phone">
                                    <a
                                        href="{{ $emailAdminContactUrl }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        >WhatsApp Pengelola Email Dinas</a>
                                </p>
                            @else
                                <p class="request-email-access-notice__phone">Silakan hubungi helpdesk internal untuk informasi kontak pengelola email.</p>
                            @endif
                        </div>
                    </details>

                    <section class="request-step request-entry">
                        <div class="request-step-title">
                            <span class="request-step-number">1</span>
                            <div>
                                <h2>Mulai Permohonan</h2>
                            </div>
                        </div>

                        <div class="request-entry-grid">
                            <div class="field-group">
                                <label for="nik">
                                    <span>NIK / NIP <span class="required-mark">*</span></span>
                                    <input
                                        id="nik"
                                        name="nik"
                                        type="text"
                                        inputmode="numeric"
                                        pattern="([0-9]{16}|[0-9]{18})"
                                        minlength="16"
                                        maxlength="18"
                                        required
                                        autocomplete="off"
                                        value="{{ old('nik') }}"
                                        placeholder="NIK 16 digit / NIP 18 digit"
                                        aria-describedby="nik-help nik-status" />
                                </label>

                                <p class="small muted" id="nik-help">NIK 16 digit atau NIP 18 digit, tanpa spasi.</p>

                                <p
                                    class="directory-lookup-status small muted"
                                    id="nik-status"
                                    role="status"
                                    aria-live="polite"></p>
                                <button
                                    type="button"
                                    id="email-help-trigger"
                                    class="tte-ux-help-link"
                                    hidden>
                                    Data belum ditemukan? Hubungi Pengelola Email Dinas
                                </button>
                            </div>

                            <label for="layanan">
                                <span>Jenis Layanan <span class="required-mark">*</span></span>
                                <select id="layanan" name="layanan" required>
                                    <option value="">Pilih jenis permohonan</option>
                                    @foreach (\App\Models\WaMessageTemplate::SERVICES as $code => $label)
                                        <option
                                            value="{{ $code }}"
                                            @selected (old('layanan') === $code)>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                            </label>
                        </div>
                    </section>

                    <p id="request-details-pending" class="request-pending-note small muted" role="status">Data pemohon tampil otomatis setelah NIK/NIP ditemukan.</p>

                    <section
                        class="request-step request-details"
                        id="request-details"
                        hidden
                        aria-labelledby="request-details-title">
                        <div class="request-step-title">
                            <span class="request-step-number">2</span>
                            <div>
                                <h2 id="request-details-title">Data Pemohon</h2>
                            </div>
                        </div>
                        <p class="small muted request-inline-note">Data belum sesuai? Anda bisa memperbaikinya. Email Gov mengikuti direktori.</p>
                        <div class="public-fields">
                            <label for="nama_user"
                                >Nama Lengkap <span class="required-mark">*</span>
                                <input
                                    id="nama_user"
                                    name="nama_user"
                                    maxlength="160"
                                    required
                                    value="{{ old('nama_user') }}"
                                    autocomplete="name"
                                    placeholder="Nama lengkap sesuai identitas" />
                            </label>
                            <label for="jabatan"
                                >Jabatan <span class="required-mark">*</span>
                                <input
                                    id="jabatan"
                                    name="jabatan"
                                    maxlength="180"
                                    required
                                    value="{{ old('jabatan') }}"
                                    placeholder="Jabatan saat ini" />
                            </label>
                            <label for="opd"
                                >Unit Kerja / OPD <span class="required-mark">*</span>
                                <input
                                    id="opd"
                                    name="opd"
                                    maxlength="180"
                                    required
                                    value="{{ old('opd') }}"
                                    placeholder="Unit kerja saat ini" />
                            </label>
                            <div class="field-group" id="uptd-field" hidden>
                                <label for="uptd_display"
                                    >UPTD
                                    <input
                                        id="uptd_display"
                                        type="text"
                                        value=""
                                        readonly
                                        aria-readonly="true"
                                        autocomplete="off"
                                        aria-describedby="uptd-help" />
                                </label>
                                <p class="small muted" id="uptd-help">Sesuai direktori.</p>
                            </div>
                            <div class="field-group request-email-group">
                                <label for="email_display"
                                    >Email Gov <span class="required-mark">*</span>
                                    <input
                                        id="email_display"
                                        type="email"
                                        value=""
                                        readonly
                                        aria-readonly="true"
                                        autocomplete="off"
                                        placeholder="Diisi otomatis dari direktori"
                                        aria-describedby="email-help" />
                                </label>
                                <p class="small muted" id="email-help">Diisi otomatis dari direktori.</p>
                            </div>
                            <div class="field-group wa-phone-field">
                                <label for="no_wa"
                                    >Nomor WhatsApp aktif
                                    <span class="required-mark">*</span></label>
                                <div class="wa-phone-input">
                                    <span class="wa-phone-prefix" aria-hidden="true">
                                        <span class="wa-flag-id"></span>
                                        <span class="wa-phone-code">+62</span>
                                    </span>
                                    <input
                                        id="no_wa"
                                        name="no_wa"
                                        type="tel"
                                        inputmode="numeric"
                                        pattern="8[0-9]{8,12}"
                                        minlength="9"
                                        maxlength="13"
                                        required
                                        value="{{ old('no_wa') }}"
                                        placeholder="85812341234"
                                        autocomplete="tel-national"
                                        aria-describedby="wa-help" />
                                </div>
                                <p class="small muted" id="wa-help">Masukkan nomor aktif tanpa angka 0 di depan.</p>
                            </div>
                        </div>
                    </section>

                    <section class="consent-section" aria-labelledby="terms-title">
                        <h2 id="terms-title" class="terms-title">Syarat dan Ketentuan</h2>
                        <div class="terms-divider"></div>
                        <p class="terms-intro">Kami menghargai privasi Anda dan berkomitmen untuk melindungi data pribadi yang Anda berikan kepada kami. <span class="required-mark">*</span></p>
                        {{-- TTE_UI_HOTFIX_TERMS_AMS_V180 --}}
                        <button type="button" id="terms-open" class="btn terms-open"
                            aria-haspopup="dialog" aria-controls="terms-dialog">Baca Syarat dan Ketentuan</button>
                        <p id="terms-read-status" class="terms-read-status" role="status" aria-live="polite">Buka Syarat dan Ketentuan, lalu gulir sampai akhir untuk mengaktifkan persetujuan.</p>
                        <dialog id="terms-dialog" class="terms-dialog" aria-labelledby="terms-dialog-title">
                            <header class="terms-dialog-header">
                                <h2 id="terms-dialog-title">Syarat dan Ketentuan</h2>
                                <button type="button" id="terms-close" class="btn terms-close" aria-label="Tutup Syarat dan Ketentuan">Tutup</button>
                            </header>
                            <div class="terms-content" id="terms-content" tabindex="0" autofocus
                                role="region" aria-label="Isi syarat dan ketentuan"
                                aria-describedby="terms-modal-status">
                                @include ('public.terms')
                            </div>
                            <footer class="terms-dialog-footer">
                                <p id="terms-modal-status" role="status" aria-live="polite">Gulir isi Syarat dan Ketentuan sampai akhir.</p>
                                <button type="button" id="terms-done" class="btn terms-done" disabled>Selesai membaca</button>
                            </footer>
                        </dialog>
                        <noscript><p>Aktifkan JavaScript untuk membaca dan menyetujui Syarat dan Ketentuan.</p></noscript>
                        <label class="public-check terms-agreement">
                            <input
                                type="checkbox"
                                name="persetujuan"
                                value="1"
                                required
                                disabled
                                aria-describedby="terms-read-status" />
                            <span>Saya setuju dengan Syarat dan Ketentuan yang berlaku.</span>
                        </label>
                    </section>

                    <div class="signature-section">
                        <div class="section-heading">
                            <h2>Tanda Tangan Persetujuan <span class="required-mark">*</span></h2>
                            <button
                                type="button"
                                id="signature-clear"
                                class="btn btn-outline btn-small">
                                Bersihkan
                            </button>
                        </div>
                        <canvas
                            id="signature-pad"
                            width="620"
                            height="185"
                            aria-label="Area tanda tangan, gunakan mouse atau sentuhan"
                            role="img"></canvas>
                        <p class="small muted">Tanda tangan persetujuan, bukan TTE tersertifikasi BSrE.</p>
                        <p class="small signature-feedback" id="signature-status" role="status" aria-live="polite">Tanda tangan belum diisi.</p>
                    </div>
                    <p class="request-security-tip">Jangan masukkan password, passphrase, atau OTP pada formulir.</p>
                    <button id="public-submit" class="btn btn-primary full" type="submit" disabled>
                        Kirim Permohonan TTE →
                    </button>
                </form>
            </section>
        </div>
    </div>

    <dialog
        id="certificate-warning"
        class="certificate-dialog"
        role="alertdialog"
        aria-modal="true"
        aria-labelledby="certificate-warning-title"
        aria-describedby="certificate-warning-message certificate-warning-expiry">
        <div class="certificate-dialog__icon" aria-hidden="true">
            <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M10.3 3.9 2.5 18a2 2 0 0 0 1.7 3h15.6a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z" />
                <path d="M12 9v4m0 4h.01" />
            </svg>
        </div>
        <h2 id="certificate-warning-title">Jenis layanan tidak sesuai</h2>
        <p id="certificate-warning-message"></p>
        <p id="certificate-warning-expiry" class="certificate-dialog__expiry" hidden></p>
        <p class="certificate-dialog__note">Permohonan belum dikirim. Sesuaikan jenis layanan untuk melanjutkan.</p>
        <div class="certificate-dialog__actions">
            <button
                type="button"
                id="certificate-warning-action"
                class="btn certificate-dialog__primary"
                hidden></button>
            <button type="button" class="btn btn-outline" data-certificate-close autofocus>
                Kembali ke formulir
            </button>
        </div>
    </dialog>
    @error ('layanan')
        <dialog
            id="certificate-server-warning"
            class="certificate-dialog"
            role="alertdialog"
            aria-modal="true"
            aria-labelledby="certificate-server-title"
            aria-describedby="certificate-server-message">
            <div class="certificate-dialog__icon" aria-hidden="true">!</div>
            <h2 id="certificate-server-title">Periksa jenis layanan</h2>
            <p id="certificate-server-message">{{ $message }}</p>
            <div class="certificate-dialog__actions">
                <button
                    type="button"
                    class="btn certificate-dialog__primary"
                    data-certificate-close
                    autofocus>
                    Kembali ke formulir
                </button>
            </div>
        </dialog>
    @enderror

    <div
        class="directory-modal"
        id="email-help-modal"
        hidden
        role="dialog"
        aria-modal="true"
        aria-labelledby="email-modal-title">
        <div class="directory-modal-backdrop" data-close-directory-modal></div>
        <div class="directory-modal-body" tabindex="-1">
            <div class="directory-modal-icon" aria-hidden="true">!</div>
            <h2 id="email-modal-title">Username Email Belum Tersedia</h2>
            <p>NIK/NIP belum ditemukan atau belum memiliki Email Gov. Hubungi Pengelola Email Dinas untuk bantuan.</p>
            <div class="directory-modal-actions">
                @php ($contactUrl = config('email_directory.admin_contact_url'))
                @if (is_string($contactUrl) && str_starts_with($contactUrl, 'https://wa.me/'))
                    <a
                        href="{{ $contactUrl }}"
                        class="btn btn-primary"
                        target="_blank"
                        rel="noopener noreferrer"
                        data-email-admin-wa="1"
                        >Hubungi Pengelola via WhatsApp</a>
                @else
                    <span
                        class="small muted">Nomor WhatsApp pengelola email belum dikonfigurasi. Silakan hubungi helpdesk internal.</span>
                @endif
                <button type="button" class="btn btn-outline" id="email-modal-close">
                    Periksa NIK Kembali
                </button>
            </div>
        </div>
    </div>
    <script src="{{ \App\Support\VersionedAsset::url('js/tte-request.js') }}" defer></script>
@endsection
