<section class="card" id="tte-applicant-notifications" data-ticket-panel="notifications">
    <h2>Tanda terima otomatis &amp; notifikasi AMS</h2>
    <p class="small muted">Tanda terima, hasil AMS, pemberitahuan tautan dan notifikasi akhir. Diterima penyedia belum memastikan pesan sampai ke penerima.</p>
    @forelse ($ticket->applicantNotifications as $notice)
        <div class="tte-metric-row">
            <div>
                <strong>{{
                    $notice->channel === 'whatsapp'
                        ? 'WhatsApp · Fonnte'
                        : 'Email · SMTP'
                }}</strong>
                <p class="small">{{
                    $notice->event_type === 'ticket_received'
                        ? 'Tanda terima permohonan'
                        : \App\Models\WaMessageTemplate::EVENTS[$notice->payload['event'] ?? ''] ??
                            $notice->event_type
                }}</p>
                <p class="small muted">{{ $notice->status_label }} · {{ $notice->attempts }} percobaan</p>
                @if ($notice->accepted_at)
                    <small>{{
                        $notice->accepted_at
                            ->timezone('Asia/Jakarta')
                            ->format('d M Y, H:i')
                    }} WIB</small>
                @endif
                @if ($notice->status === 'unknown')
                    <p class="small">Periksa laporan penyedia sebelum mengirim pesan lagi.</p>
                @endif
            </div>
            @if (in_array($notice->status, ['failed', 'disabled'], true) &&
                $notice->attempts < 5 &&
                ($notice->event_type === 'ticket_received' ||
                    (app(\App\Services\AmsWhatsAppNotifier::class)->enabled() &&
                        app(\App\Services\AmsWhatsAppNotifier::class)->isCurrent($notice, $ticket))) &&
                app(\App\Services\ApplicantNotifier::class)->enabled($notice->channel) &&
                (auth()->user()->isAdmin() || $ticket->claimed_by === auth()->id()))
                <form
                    method="post"
                    action="{{ route('tickets.applicant-notifications.retry',[$ticket,$notice]) }}">
                    @csrf
                    <button class="btn btn-outline" type="submit">Coba lagi</button>
                </form>
            @endif
        </div>
    @empty
        <p class="muted">Tiket ini belum memiliki tanda terima otomatis. Tiket lama tidak dikirim ulang secara massal.</p>
    @endforelse
</section>
