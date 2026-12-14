@extends ('layouts.app')
@section ('title', 'Lacak Tiket')
@section ('content')
    <div class="tte-tracking">
        <section class="card">
            <div class="eyebrow">LAYANAN TTE · KABUPATEN SUBANG</div>
            <h1>Lacak permohonan Anda</h1>
            <p class="muted">Gunakan nomor tiket dan salah satu identitas pemohon yang terdaftar.</p>
            @if ($failed)
                <div class="note-box" role="alert">
                    Nomor tiket atau identitas belum cocok. Periksa kembali data Anda.
                </div>
            @endif
            <form
                method="post"
                action="{{ route('public.tracking.search') }}"
                class="stack"
                autocomplete="off">
                @csrf
                <label for="tracking-ticket"
                    >Nomor tiket<input
                        id="tracking-ticket"
                        name="ticket"
                        required
                        maxlength="40"
                        value="{{ $number }}"
                        placeholder="TTE-20261204-000001"
                /></label>
                <label for="tracking-identity"
                    >Email / NIP / NIK pemohon<input
                        id="tracking-identity"
                        name="identity"
                        required
                        maxlength="255"
                        autocomplete="off"
                        placeholder="Masukkan salah satu identitas"
                /></label>
                <button class="btn btn-primary" type="submit">Lacak Tiket</button>
            </form>
            <p class="small muted">Identitas tidak ditampilkan di tautan. Untuk tiket lama tanpa NIP/NIK terverifikasi, gunakan email permohonan.</p>
        </section>
        @if ($ticket)
            <section class="card" aria-live="polite">
                <div class="eyebrow">STATUS PERMOHONAN</div>
                <h2>{{ $ticket->ticket_number }}</h2>
                <span class="badge">{{ $ticket->status_label }}</span>
                <p>{{ $ticket->service_label }}</p>
                <ol class="tte-tracking-timeline">
                    <li><strong>Permohonan diterima</strong><span>{{
                            $ticket->created_at
                                ->timezone('Asia/Jakarta')
                                ->format('d M Y, H:i')
                        }} WIB</span></li>
                    <li>
                        <strong>{{
                            $ticket->claimed_at
                                ? 'Ditangani verifikator'
                                : 'Menunggu verifikator'
                        }}</strong>
                        @if ($ticket->claimed_at)
                            <span>{{
                                $ticket->claimed_at
                                    ->timezone('Asia/Jakarta')
                                    ->format('d M Y, H:i')
                            }} WIB</span>
                        @endif
                    </li>
                    @if ($ticket->status === 'Done')
                        <li>
                            <strong>{{ $ticket->service_outcome === \App\Models\Ticket::OUTCOME_AUTO_CLOSED_UNCONFIRMED ? 'Tiket ditutup otomatis' : 'Layanan selesai' }}</strong><span>{{
                                $ticket->completed_at
                                    ?->timezone('Asia/Jakarta')
                                    ->format('d M Y, H:i')
                            }} WIB</span>
                            <p>{{ $ticket->service_outcome_label }}</p>
                        </li>
                    @elseif ($ticket->status === 'Returned')
                        <li>
                            <strong>Perlu pengajuan ulang</strong>
                            <p>Ikuti arahan petugas melalui kanal layanan resmi.</p>
                        </li>
                    @else
                        <li>
                            <strong>Proses belum selesai</strong>
                            <p>Pantau WhatsApp dan email Anda untuk tindak lanjut petugas.</p>
                        </li>
                    @endif
                </ol>
            </section>
        @endif
        <a class="btn btn-outline" href="{{ route('public.form') }}">Formulir Permohonan</a>
    </div>
@endsection
