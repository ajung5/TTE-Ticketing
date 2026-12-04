{{-- TTE_AMS_FONNTE_V1: provider acceptance is not a delivery receipt. --}}
@if ($apiNotice)
    <div class="note-box mt" role="status">
        <strong>Fonnte: {{ $apiNotice->status_label }}</strong>
        @if ($apiNotice->provider_message_id)
            <p class="small muted">Message ID: {{ $apiNotice->provider_message_id }}</p>
        @endif
        @if ($apiNotice->error_code)
            <p class="small muted">Kode: {{ $apiNotice->error_code }}</p>
        @endif
        @if (in_array($apiNotice->status, ['queued', 'sending'], true))
            <p class="small muted">Sedang diproses oleh antrean. Muat ulang halaman untuk memperbarui status.</p>
        @elseif ($apiNotice->status === 'provider_accepted')
            <p class="small muted">Permintaan diterima Fonnte; belum merupakan bukti pesan sampai ke pemohon.</p>
            @if (!$apiConfirmed)
                <form method="post" action="{{ $apiConfirmUrl }}" class="mt">
                    @csrf
                    <input type="hidden" name="api_notification_id" value="{{ $apiNotice->id }}" />
                    <button class="btn btn-outline full" type="submit">
                        {{
                            $apiConfirmLabel ??
                                'Konfirmasi Tindak Lanjut'
                        }}
                    </button>
                </form>
            @else
                <p class="small">Tindak lanjut dikonfirmasi petugas.</p>
            @endif
        @elseif ($apiNotice->status === 'unknown')
            <p class="small">Periksa dashboard Fonnte. Jangan kirim ulang sebelum hasil diketahui.</p>
        @elseif (in_array($apiNotice->status, ['failed', 'disabled'], true))
            <p class="small">Gunakan Coba lagi pada panel notifikasi otomatis, atau pilih WhatsApp manual. Jangan lakukan keduanya.</p>
        @endif
    </div>
@elseif ($apiCanSend ?? false)
    <form method="post" action="{{ route('tickets.whatsapp.fonnte', $ticket) }}" class="mt">
        @csrf
        <input type="hidden" name="kind" value="{{ $apiKind }}" />
        @if ($apiKind === 'service')
            <input type="hidden" name="event" value="{{ $serviceEvent }}" />
            <input
                type="hidden"
                name="revision"
                value="{{ (int) $ticket->ams_notification_revision }}" />
        @endif
        <button type="submit" class="btn btn-wa full">
            {{
                $apiSendLabel ??
                    'Kirim Notifikasi melalui Fonnte'
            }}
        </button>
    </form>
@endif
