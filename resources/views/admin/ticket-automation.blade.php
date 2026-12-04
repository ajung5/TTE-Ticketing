@extends ('layouts.app')
@section ('title', 'Otomatisasi Layanan')
@section ('content')
    <div class="page-heading"><div><div class="eyebrow">ADMIN / PENGATURAN</div><h1>Otomatisasi Layanan</h1><p class="muted">Penutupan tiket berbasis kelayakan hasil AMS dan notifikasi.</p></div><a class="btn btn-outline" href="{{ route('admin.templates.index') }}">Preset WhatsApp</a></div>
    <div class="stat-grid">
        @foreach (['enrolled' => 'Tiket terdaftar', 'due' => 'Melewati deadline', 'blocked' => 'Ditahan saat evaluasi', 'closed' => 'Selesai otomatis hari ini'] as $key => $label)
            <section class="card"><p class="small muted">{{ $label }}</p><h2>{{ $stats[$key] }}</h2></section>
        @endforeach
    </div>
    <section class="card stack">
        <h2>Kebijakan auto-close</h2>
        <form class="stack" method="post" action="{{ route('admin.automation.update') }}">
            @csrf
            @method ('PUT')
            <label>Status <select name="enabled"><option value="0" @selected (!$policy->enabled)>Nonaktif</option><option value="1" @selected ($policy->enabled)>Aktif</option></select></label>
            <label>Batas sejak diambil/dialihkan <select name="hours">@foreach ([12,24,48,72] as $hours)<option value="{{ $hours }}" @selected ((int) $policy->hours === $hours)>{{ $hours }} jam</option>@endforeach</select></label>
            <label>Peringatan sebelum deadline <select name="warning_hours">@foreach ([1,2,4,6] as $hours)<option value="{{ $hours }}" @selected ((int) $policy->warning_hours === $hours)>{{ $hours }} jam</option>@endforeach</select></label>
            <div class="note-box"><strong>Kontrol wajib</strong><p>Hasil AMS yang memenuhi syarat, konfirmasi tindakan relevan, notifikasi diterima Fonnte atau konfirmasi manual yang sah. Tiket belum tuntas tidak ditutup. Notifikasi Selesai + Survei masuk antrean setelah penutupan.</p><p class="small muted">Penerimaan Fonnte bukan bukti delivery. Pengaktifan hanya mendaftarkan tiket yang baru diambil/dialihkan; tiket lama tidak diikutsertakan otomatis. Menonaktifkan menghentikan evaluasi; mengaktifkan kembali melanjutkan deadline yang sudah ada.</p></div>
            <button class="btn btn-primary" type="submit">Simpan Pengaturan</button>
        </form>
    </section>
    <section class="card stack mt"><h2>Monitoring deadline</h2><p class="small muted">Alasan kelayakan dihitung saat halaman dibuka. Status ditahan pada statistik mengikuti evaluasi scheduler terakhir.</p>
        <div style="overflow-x:auto"><table><thead><tr><th>Tiket</th><th>Deadline (WIB)</th><th>Kelayakan</th></tr></thead><tbody>
            @forelse ($tickets as $ticket)
                <tr><td>{{ $ticket->ticket_number ?? '#'.$ticket->id }}</td><td>{{ $ticket->auto_close_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</td><td>{{ $completion->reasonLabel($completion->eligibility($ticket)) }}</td></tr>
            @empty <tr><td colspan="3">Belum ada tiket terdaftar.</td></tr> @endforelse
        </tbody></table></div>{{ $tickets->links() }}
    </section>
@endsection
