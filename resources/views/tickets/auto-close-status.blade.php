@if ($ticket->auto_closed_at)
    <div class="alert success" role="status"><strong>Selesai otomatis</strong> · {{ $ticket->auto_closed_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB.</div>
@elseif ($ticket->status === 'In Progress' && $ticket->auto_close_at)
    @php
        $automationPolicy = app(\App\Services\TicketAutomationSettings::class)->current();
        $autoCompletion = app(\App\Services\TicketCompletionService::class);
        $autoReason = $autoCompletion->eligibility($ticket);
        $autoSeconds = max(0, $ticket->auto_close_at->timestamp - now()->timestamp);
        $autoWarning = $autoSeconds <= ((int) $ticket->auto_close_warning_hours * 3600);
    @endphp
    <div class="note-box {{ $autoWarning ? 'notice-blue' : '' }}" role="status">
        <strong>{{ !$automationPolicy->enabled ? 'Auto-close dijeda' : ($autoSeconds === 0 ? 'Deadline auto-close terlewati' : 'Deadline auto-close') }}</strong>
        <p>{{ $ticket->auto_close_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB · {{ intdiv($autoSeconds,3600) }}j {{ intdiv($autoSeconds % 3600,60) }}m tersisa (saat halaman dimuat).</p>
        <p>{{ $autoCompletion->reasonLabel($autoReason) }}. {{ !$automationPolicy->enabled ? 'Penutupan dijeda hingga otomatisasi diaktifkan kembali.' : ($autoReason ? 'Tiket di luar lingkup otomatisasi.' : 'Tiket ditutup tanpa menunggu konfirmasi atau hasil AMS.') }}</p>
    </div>
@endif
