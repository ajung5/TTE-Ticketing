@php
    $groups = [
        'activation_status' => [
            'Status AMS',
            'Status AMS',
            $ticket->layanan === 'Pendaftaran'
                ? [
                    'activated' => 'Verified',
                    'not_activated' => 'Belum daftar',
                    'registered_new' => 'New',
                ]
                : ['activated' => 'Verified', 'not_activated' => 'Belum aktivasi'],
        ],
        'wa_verification_status' => [
            'Status verifikasi nomor WhatsApp',
            'WhatsApp',
            ['verified' => 'Sudah terverifikasi', 'unverified' => 'Belum terverifikasi'],
        ],
        'certificate_issuance_status' => [
            'Status penerbitan Sertifikat Elektronik',
            'Penerbitan SE',
            ['issued' => 'Sudah Terbit', 'not_issued' => 'Belum Terbit'],
        ],
        'certificate_validity_status' => [
            'Status Sertifikat Elektronik',
            'Status SE',
            [
                'active' => 'Aktif',
                'expired' => 'Kedaluwarsa (Expired)',
                'revoked' => 'Dicabut (Revoke)',
            ],
        ],
        'service_alignment_status' => [
            'Kesesuaian pilihan layanan',
            'Kesesuaian',
            [
                'suitable' => $continuationMismatch ? 'Lanjut pada tiket ini' : 'Sesuai',
                'unsuitable' => 'Belum sesuai',
            ],
        ],
        'recommended_service' => [
            'Layanan yang disarankan setelah klarifikasi',
            'Rekomendasi',
            [
                'Reset Passphrase' => 'Reset Passphrase',
                'Pembaruan' => 'Pembaruan Sertifikat Elektronik',
            ],
        ],
    ];
    $retry = session()->hasOldInput('activation_status') || $errors->has('activation_status');
    $answer = fn($name) => $retry ? old($name) : $ticket->{$name};
    $note = $answer('wa_verification_note');
    $savedCorrection =
        in_array($ticket->recommended_service, ['Reset Passphrase', 'Pembaruan'], true) &&
        $ticket->recommended_service !== $ticket->layanan;
@endphp
<noscript class="tte-ams-noscript"><p>Aktifkan JavaScript untuk menampilkan tahapan pemeriksaan AMS.</p></noscript>
<div class="tte-ams-compact-grid">
    @foreach ($groups as $name => [$question, $shortLabel, $options])
        @php
            $first = $loop->first;
            $selected = $answer($name);
            if (
                !$retry &&
                $name === 'service_alignment_status' &&
                $ticket->certificate_validity_status === 'active'
            ) {
                // A prior automatic mismatch can continue on this ticket without a new recommendation.
                if ($savedCorrection) {
                    $selected = 'unsuitable';
                } elseif ($continuationMismatch) {
                    $selected = 'suitable';
                } elseif ($selected === 'unsuitable') {
                    $selected = null;
                }
            }
        @endphp
        <fieldset
            class="ams-conditional ams-field"
            data-ams-field="{{ $name }}"
            data-summary-label="{{ $shortLabel }}"
            @if (!$first) hidden disabled @endif>
            <legend>
                <span class="tte-ams-step-caption">
                    <span class="tte-ams-step-title">
                        <span class="tte-ams-step-number" aria-hidden="true">{{ str_pad((string) min($loop->iteration, 5), 2, '0', STR_PAD_LEFT) }}</span>
                        <span>{{ $question }}</span>
                    </span>
                    @if ($first)
                        <span class="tte-ams-step-hint">Wajib dipilih</span>
                    @endif
                </span>
            </legend>
            <div class="ams-choices{{ $first ? ' tte-ams-status-grid' : '' }}">
                @foreach ($options as $value => $label)
                    @continue ($name === 'recommended_service' && $value === $ticket->layanan)
                    @php
                        $statusDescription = $first ? match ($value) {
                            'activated' => 'Akun sudah aktif',
                            'registered_new' => 'Menunggu aktivasi',
                            'not_activated' => $ticket->layanan === 'Pendaftaran' ? 'Akun belum tersedia' : 'Akun belum aktif',
                            default => '',
                        } : null;
                        $statusKind = $first ? match ($value) {
                            'activated' => 'verified',
                            'registered_new' => 'new',
                            'not_activated' => $ticket->layanan === 'Pendaftaran' ? 'unregistered' : 'new',
                            default => '',
                        } : null;
                    @endphp
                    <label class="ams-choice{{ $first ? ' tte-ams-status-choice' : '' }}" @if ($first) data-ams-status-kind="{{ $statusKind }}" @endif>
                        @if ($first)
                            <span class="tte-ams-status-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    @if ($statusKind === 'new')
                                        <circle cx="12" cy="12" r="9" />
                                        <path d="M12 7v5l3 2" />
                                    @else
                                        <circle cx="9" cy="7" r="3" />
                                        <path d="M3 20v-2a6 6 0 0 1 12 0v2" />
                                        @if ($statusKind === 'verified')
                                            <path d="m16 10 2 2 4-4" />
                                        @else
                                            <path d="M19 8v6m-3-3h6" />
                                        @endif
                                    @endif
                                </svg>
                            </span>
                        @endif
                        <input
                            type="radio"
                            name="{{ $name }}"
                            value="{{ $value }}"
                            data-ams-choice-label="{{ $label }}"
                            @checked ($selected === $value)
                            @required ($first) />
                        @if ($first)
                            <span class="tte-ams-status-copy">
                                <strong>{{ $label }}</strong>
                                <small>{{ $statusDescription }}</small>
                            </span>
                        @else
                            <span>{{ $label }}</span>
                        @endif
                    </label>
                @endforeach
            </div>
            @if ($name === 'service_alignment_status')
                <p class="small muted">Pilih “Belum sesuai” jika pemohon perlu mengajukan layanan lain.</p>
            @endif
        </fieldset>
    @endforeach
</div>
<section class="ams-summary" aria-labelledby="ams-summary-heading" hidden>
    <h3 id="ams-summary-heading">
        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
            <circle cx="12" cy="12" r="9" /><path d="M12 11v5m0-8h.01" />
        </svg>
        Ringkasan &amp; tindak lanjut
    </h3>
    <p id="ams-decision-preview" role="status" aria-live="polite" aria-atomic="true"></p>
    <dl class="ams-recap"></dl>
</section>
<div class="tte-ams-note">
    <label for="ams-note">Catatan pemeriksaan (opsional)</label>
    <textarea
        id="ams-note"
        name="wa_verification_note"
        rows="2"
        maxlength="500"
        placeholder="Tambahkan catatan hasil pemeriksaan AMS tanpa OTP atau passphrase">{{ is_string($note) ? $note : '' }}</textarea>
    @error ('wa_verification_note')
        <p class="small" role="alert">{{ $message }}</p>
    @enderror
</div>
{{-- TTE_AMS_AUTO_TRIGGER_V2 --}}
@if ($ticket->source !== 'simulated' && app(\App\Services\AmsWhatsAppNotifier::class)->enabled())
    {{-- TTE_UI_HOTFIX_TERMS_AMS_V180 --}}
    <section class="ams-confirmation mt" aria-labelledby="ams-confirmation-title">
        <h3 id="ams-confirmation-title">Konfirmasi tindakan pelayanan AMS</h3>
        <label class="ams-confirmation-choice" for="ams-action-confirmed">
            <input
                type="checkbox"
                id="ams-action-confirmed"
                name="ams_action_confirmed"
                value="1"
                aria-describedby="ams-confirmation-help" />
            <span>Saya telah melakukan tindakan <strong>{{ $ticket->service_label }}</strong> melalui AMS BSrE sesuai hasil pemeriksaan ini.</span>
        </label>
        <p class="ams-confirmation-help" id="ams-confirmation-help">Centang hanya jika tindakan benar-benar sudah diproses. Saat hasil disimpan, pesan Reset, Pembaruan atau Pendaftaran Diproses akan masuk antrean Fonnte otomatis bila sesuai keputusan AMS. Hasil faktual (misalnya WA belum terverifikasi atau SE belum terbit) tetap dikirim otomatis tanpa centang. Tidak perlu membuka WhatsApp lagi untuk pengiriman yang sudah masuk antrean.</p>
        @error ('ams_action_confirmed')
            <p class="small" role="alert">{{ $message }}</p>
        @enderror
    </section>
@endif
<div class="ams-actions">
    <button type="button" class="btn btn-outline" data-ams-restart aria-label="Reset hasil pemeriksaan AMS">
        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10a9 9 0 1 1 2.7 6.4M3 4v6h6" /></svg>
        Reset
    </button>
    <button type="submit" class="btn btn-primary" disabled>
        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h12l4 4v12a2 2 0 0 1-2 2zM7 3v6h10V3M7 21v-8h10v8" /></svg>
        Simpan Hasil Pemeriksaan AMS
    </button>
</div>
