@extends ('layouts.app')
@section ('title', 'Preset WhatsApp')
@push ('page-styles')
    <link rel="stylesheet" href="{{ \App\Support\VersionedAsset::url('admin-overview/preset-report.css') }}" />
@endpush
@section ('content')
    <div class="page-heading">
        <div>
            <div class="eyebrow">ADMIN / PENGATURAN</div>
            <h1>Pusat Notifikasi WhatsApp</h1>
            <p class="muted">Preset notifikasi untuk alur pemeriksaan AMS BSrE dan penyelesaian tiket.</p>
        </div>
        <span
            class="pill pill-blue">{{ count(\App\Models\WaMessageTemplate::EVENTS) }} jenis notifikasi</span>
    </div>
    <div class="note-box notice-blue">
        <strong>Fonnte API · {{ app(\App\Services\AmsWhatsAppNotifier::class)->enabled() ? 'Kanal AMS aktif' : 'Kanal AMS nonaktif' }}</strong>
        <p class="small muted">Preset untuk Reset, Pembaruan, dan Pendaftaran dipisahkan. Tautan survei internal otomatis ditambahkan ke notifikasi Selesai. Jangan meminta OTP, password, atau passphrase.</p>
    </div>
    <div class="stat-grid tte-notification-stats">
        <section class="card"><p class="small muted">Preset layanan</p><h2>{{ count(\App\Models\WaMessageTemplate::EVENTS) }}</h2></section>
        <section class="card"><p class="small muted">Provider</p><h2>Fonnte</h2><p class="small muted">Status konfigurasi, bukan bukti koneksi/delivery.</p></section>
        <section class="card"><p class="small muted">Otomatisasi</p><a class="btn btn-outline" href="{{ route('admin.automation.index') }}">Pengaturan &amp; monitoring</a></section>
    </div>
    @php
        $presetGroups = ['Layanan' => ['reset','renewal','registration'], 'Hasil AMS' => \App\Services\AmsWhatsAppNotifier::FACT_EVENTS, 'Kirim ulang' => ['activation_link','renewal_link','wa_verify_link','reset_resend'], 'Penyelesaian' => ['completed']];
        $selectedPreset = old('return_preset', request()->query('preset', 'reset'));
        if (!is_string($selectedPreset) || !array_key_exists($selectedPreset, \App\Models\WaMessageTemplate::EVENTS)) { $selectedPreset = 'reset'; }
    @endphp
    <div class="tte-notification-toolbar card" data-preset-toolbar hidden>
        <label for="preset-search">Cari preset <input type="search" id="preset-search" data-preset-search placeholder="Nama notifikasi atau event" /></label>
        <label for="preset-category">Kategori <select id="preset-category" data-preset-category><option value="">Semua kategori</option>@foreach (array_keys($presetGroups) as $group)<option>{{ $group }}</option>@endforeach</select></label>
        <p class="small muted" data-preset-empty hidden>Preset tidak ditemukan.</p>
    </div>
    <p class="small muted tte-preset-hint">Pilih preset. Perubahan belum disimpan sampai tombol Simpan Preset ditekan.</p>
    <div class="tte-notification-center">
        <nav class="card tte-preset-nav" aria-label="Daftar preset" data-preset-nav hidden>
            @foreach ($presetGroups as $group => $events)
                <details class="tte-preset-group" name="tte-wa-group" data-preset-nav-group="{{ $group }}" @if(in_array($selectedPreset, $events, true)) open @endif>
                    <summary class="tte-preset-group-summary">
                        <strong>{{ $group }}</strong>
                        <span class="tte-preset-group-count">{{ count($events) }}</span>
                        <svg class="tte-preset-chevron" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="tte-preset-group-items">
                        @foreach ($events as $code)
                            <button type="button" class="btn btn-ghost tte-preset-nav-button" data-preset-select="{{ $code }}" data-preset-group="{{ $group }}" aria-pressed="{{ $selectedPreset === $code ? 'true' : 'false' }}">{{ \App\Models\WaMessageTemplate::EVENTS[$code] }}</button>
                        @endforeach
                    </div>
                </details>
            @endforeach
        </nav>
        <section class="stack">
            @foreach (\App\Models\WaMessageTemplate::EVENTS as $eventCode => $eventLabel)
                @php
                    $template = $templates->get($eventCode);
                    $trigger = match (true) {
                        in_array($eventCode, \App\Services\AmsWhatsAppNotifier::ACTION_EVENTS, true) => 'Simpan AMS dengan konfirmasi tindakan pelayanan atau tombol kirim Fonnte.',
                        in_array($eventCode, \App\Services\AmsWhatsAppNotifier::FACT_EVENTS, true) => 'Saat keputusan pemeriksaan AMS sesuai event ini (jika event dipilih backend).',
                        $eventCode === 'completed' => 'Setelah tiket berstatus Selesai, termasuk auto-close.',
                        default => 'Setelah tindakan pengiriman ulang tautan AMS dicatat.',
                    };
                @endphp
                <details
                    class="card template-card tte-preset-detail"
                    name="tte-wa-preset"
                    data-preset-code="{{ $eventCode }}"
                    @if ($selectedPreset === $eventCode) open @endif>
                    <summary class="section-heading tte-preset-summary">
                        <div>
                            <div class="eyebrow">NOTIFIKASI {{ $loop->iteration }}</div>
                            <h2>{{ $eventLabel }}</h2>
                        </div>
                        <span
                            class="pill {{ $eventCode === 'completed' ? 'pill-green' : 'pill-blue' }}">
                            {{
                                \App\Models\WaMessageTemplate::TEMPLATE_SERVICE_CODES[
                                    $eventCode
                                ] === '*'
                                    ? 'Semua Layanan'
                                    : \App\Models\WaMessageTemplate::TEMPLATE_SERVICE_CODES[$eventCode]
                            }}
                        </span>
                    </summary>
                    @if ($template)
                        <form
                            method="post"
                            action="{{ route('admin.templates.update', $template) }}"
                            class="stack">
                            @csrf
                            @method ('PUT')
                            <input type="hidden" name="return_preset" value="{{ $eventCode }}" />
                            <div class="note-box"><strong>Trigger pengiriman</strong><p class="small muted">{{ $trigger }} Pengiriman manual tetap tersedia sesuai status notifikasi.</p></div>
                            <div class="tte-preset-workspace"><div class="stack">
                            @if ($eventCode === 'wa_verify_link')
                                <p class="small muted">Arahkan pemohon ke chat WhatsApp dari BSrE yang berisi tautan verifikasi nomor. Pesan dari petugas hanya memberi tahu pemohon bahwa kirim ulang sudah diminta.</p>
                            @endif
                            <label for="body-{{ $eventCode }}">Isi pesan WhatsApp</label>
                            <textarea
                                id="body-{{ $eventCode }}"
                                name="body"
                                rows="9"
                                minlength="40"
                                maxlength="3500"
                                required
                                class="template-textarea"
                                >{{ old('return_preset') === $eventCode ? old('body', $template->body) : $template->body }}</textarea
                            >
                            <div class="tte-preset-quick-tokens" aria-label="Placeholder penting">
                                <span>Masukkan placeholder:</span>
                                <button
                                    type="button"
                                    class="token-insert"
                                    data-insert-token="{nama_pemohon}">
                                    {nama_pemohon}
                                </button>
                                <button
                                    type="button"
                                    class="token-insert"
                                    data-insert-token="{nomor_tiket}">
                                    {nomor_tiket}
                                </button>
                                <button
                                    type="button"
                                    class="token-insert"
                                    data-insert-token="{nama_verifikator}">
                                    {nama_verifikator}
                                </button>
                                <button
                                    type="button"
                                    class="token-insert"
                                    data-insert-token="{inisial_verifikator}">
                                    {inisial_verifikator}
                                </button>
                            </div>
                            <details class="tte-preset-inline-guide">
                                <summary>Semua Placeholder dan Panduan Penulisan</summary>
                                <div class="tte-preset-inline-guide-body">
                                    <p class="small muted">Ketuk placeholder untuk memasukkannya langsung ke preset ini. NIK pada pesan tetap tersamarkan.</p>
                                    <a href="#tte-token-guide">Lihat daftar placeholder</a>
                                    <p class="small muted mt">Wajib: {nama_pemohon}, {nomor_tiket}, serta salah satu dari {nama_verifikator} atau {inisial_verifikator}. Gunakan {survey_url} untuk notifikasi Selesai.</p>
                                </div>
                            </details>
                            <p class="small muted" data-preset-validation aria-live="polite"></p>
                            <p class="small muted" data-preset-dirty aria-live="polite"></p>
                            </div>
                            <div class="tte-preset-sample tte-preset-chat">
                                <strong>Pratinjau dengan data contoh</strong>
                                <p class="tte-preview-caption">Contoh fiktif di browser, tanpa mengambil identitas pemohon atau mengirim pesan. Tautan panduan ditambahkan otomatis sesuai status aktual; contoh di bawah mengikuti skenario uji.</p>
                                <div
                                    class="tte-preset-preview"
                                    data-tte-preset-preview
                                    data-guide-suffix="{{ \App\Services\ServiceGuide::sampleSuffix($eventCode) }}"
                                    aria-live="off"></div>
                            </div>
                            </div>
                            <div class="template-actions">
                                <span class="small muted">Terakhir diperbarui {{
                                    $template->updated_at
                                        ?->timezone('Asia/Jakarta')
                                        ->format('d M Y H:i')
                                }}</span>
                                <button class="btn btn-outline" type="button" data-preset-reset hidden>Batalkan perubahan draft</button>
                                <button class="btn btn-primary" type="submit">Simpan Preset</button>
                            </div>
                        </form>
                        <details class="tte-preset-test">
                            <summary class="tte-preset-test-summary">
                                <div>
                                    <strong>Uji pengiriman preset tersimpan (opsional)</strong>
                                    <span class="small muted">Kirim satu pesan nyata ke nomor uji yang Anda kuasai.</span>
                                </div>
                                <svg class="tte-preset-chevron" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                            </summary>
                            <form method="post" action="{{ route('admin.templates.test', $template) }}" class="tte-preset-test-form">
                                @csrf
                                <input type="hidden" name="return_preset" value="{{ $eventCode }}" />
                                <label class="tte-preset-test-phone" for="preset-test-to-{{ $eventCode }}">Nomor WhatsApp uji (628...)
                                    <input id="preset-test-to-{{ $eventCode }}" type="tel" name="to" required pattern="628[0-9]{8,12}" maxlength="15" autocomplete="off" inputmode="tel" placeholder="628xxxxxxxxxx" />
                                </label>
                                <div class="tte-preset-test-note">
                                    <strong>Gunakan nomor uji, bukan nomor pemohon.</strong>
                                    <p class="small muted">Placeholder memakai data contoh dan tautan formulir/survei fiktif. Tautan panduan menggunakan APP_URL. Periksa teks literal preset sebelum mengirim. Maksimal 3 permintaan dalam 5 menit.</p>
                                </div>
                                <label class="tte-preset-test-confirm" for="preset-test-confirm-{{ $eventCode }}">
                                    <input id="preset-test-confirm-{{ $eventCode }}" type="checkbox" name="confirm_test" value="1" required />
                                    <span>Saya menguasai nomor uji dan memahami satu pesan nyata akan dikirim menggunakan preset tersimpan, bukan draft.</span>
                                </label>
                                <div class="tte-preset-test-actions">
                                    <button type="submit" class="btn btn-outline">Kirim satu pesan uji</button>
                                </div>
                            </form>
                        </details>
                    @else
                        <div class="alert error">
                            Preset belum tersedia. Jalankan
                            <code>php artisan db:seed --class=WaTemplatePresetsSeeder --force</code>.
                        </div>
                    @endif
                </details>
            @endforeach
        </section>
        <aside class="stack" id="tte-token-guide">
            <section class="card sticky-guide">
                <div class="eyebrow">PANDUAN PENULISAN</div>
                <h2>Placeholder Dinamis</h2>
                <p class="small muted">Klik token setelah memilih textarea tujuan. Token NIK tetap tersamarkan di pesan WhatsApp.</p>
                <div class="token-list">
                    @foreach (\App\Models\WaMessageTemplate::VARIABLE_DESCRIPTIONS as $token => $desc)
                        <div class="token-row">
                            <button
                                type="button"
                                class="token-insert"
                                data-insert-token="{{ $token }}"
                                title="Masukkan token ke editor">
                                {{ $token }}
                            </button>
                            <span class="small muted">{{ $desc }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="note-box">
                    <strong>Survei internal</strong>
                    <p class="small muted">Gunakan <code>{survey_url}</code> pada preset Selesai. Tautan berlaku 30 hari, dan satu tiket hanya boleh mengisi satu survei.</p>
                </div>
                <div class="note-box">
                    <strong>Token wajib</strong>
                    <p class="small muted"><code>{nama_pemohon}</code>, <code>{nomor_tiket}</code>, dan salah satu dari <code>{nama_verifikator}</code> atau <code>{inisial_verifikator}</code>.</p>
                </div>
            </section>
        </aside>
    </div>
@endsection
