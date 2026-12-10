@extends ('layouts.app')
@section ('title', 'Monitoring & Audit Center')
@push ('page-styles')
    <link rel="stylesheet" href="{{ \App\Support\VersionedAsset::url('monitoring/center.css') }}">
    <script src="{{ \App\Support\VersionedAsset::url('monitoring/center.js') }}" defer></script>
@endpush

@section ('content')
<div class="tte-monitor">
    <div class="page-heading">
        <div><div class="eyebrow">ADMIN / MONITORING</div><h1>Monitoring &amp; Audit Center</h1><p class="muted">Pantau kesehatan layanan, telusuri kendala, dan lihat aktivitas sistem dalam satu tempat.</p></div>
        <span class="pill pill-neutral">Read-only</span>
    </div>
    <nav class="tte-monitor-tabs" aria-label="Menu monitoring">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('admin.monitoring.index', ['tab' => $key]) }}" @class(['tte-monitor-tab', 'is-current' => $filters['tab'] === $key]) @if($filters['tab'] === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    @if ($result['health'])
        @php($health = $result['health'])
        <section class="tte-monitor-stats">
            @if(in_array($filters['tab'], ['health', 'sync'], true))
                <article class="card tte-monitor-stat"><p>Direktori email</p><strong>{{ number_format($health['directory_count'], 0, ',', '.') }}</strong><small>{{ $health['directory_fresh'] ? 'Data segar' : 'Perlu sinkronisasi' }}</small></article>
                <article class="card tte-monitor-stat"><p>Sinkronisasi terakhir</p><strong class="tte-monitor-small-value">{{ $health['directory_last'] }}</strong><small>{{ $health['sheet_configured'] ? 'Google Sheets terkonfigurasi' : 'Periksa konfigurasi Sheets' }} · Batas usia {{ $health['directory_max_age'] }} jam</small></article>
            @endif
            @if(in_array($filters['tab'], ['health', 'queue'], true))
                <article class="card tte-monitor-stat"><p>Pending jobs</p><strong>{{ $health['pending_jobs'] ?? '—' }}</strong><small>Driver: {{ $health['queue_driver'] }}</small></article>
                <article class="card tte-monitor-stat"><p>Failed jobs</p><strong>{{ $health['failed_jobs'] ?? '—' }}</strong><small>Indikator antrean</small></article>
            @endif
            @if($filters['tab'] === 'health')
                <article class="card tte-monitor-stat"><p>SMTP</p><strong class="tte-monitor-small-value">{{ $health['smtp_ready'] ? 'Terkonfigurasi' : 'Perlu diperiksa' }}</strong><small>Mailer: {{ $health['mailer'] }} · Konfigurasi, bukan bukti delivery</small></article>
                <article class="card tte-monitor-stat"><p>Fonnte</p><strong class="tte-monitor-small-value">{{ config('applicant_notifications.whatsapp_enabled') ? 'Aktif' : 'Nonaktif' }}</strong><small>Konfigurasi kanal, bukan status device</small></article>
            @endif
        </section>
    @endif

    @if($filters['tab'] !== 'health')
        <section class="card tte-monitor-filter">
            <h2>{{ $tabs[$filters['tab']] }}</h2>
            <form method="get" action="{{ route('admin.monitoring.index') }}" class="tte-monitor-form">
                <input type="hidden" name="tab" value="{{ $filters['tab'] }}">
                <label>Tanggal mulai<input type="date" name="from" value="{{ $filters['from'] }}"></label>
                <label>Tanggal akhir<input type="date" name="to" value="{{ $filters['to'] }}"></label>
                @if($filters['tab'] !== 'sync')
                    <label class="tte-monitor-search">Pencarian
                        <input type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" placeholder="{{ in_array($filters['tab'], ['errors', 'security'], true) ? 'Request ID, kode atau route' : 'ID atau event/queue (tepat)' }}">
                    </label>
                @endif
                @if(in_array($filters['tab'], ['errors','security'], true))
                    <label>HTTP<select name="http"><option value="">Semua</option>@foreach([400,401,403,404,405,409,419,422,429,500,502,503,504] as $status)<option value="{{ $status }}" @selected((string) $filters['http'] === (string) $status)>{{ $status }}</option>@endforeach</select></label>
                    <label>Level<select name="level"><option value="">Semua</option><option value="warning" @selected($filters['level'] === 'warning')>Warning</option><option value="error" @selected($filters['level'] === 'error')>Error</option></select></label>
                @elseif($filters['tab'] === 'audit')
                    <label>Sumber<select name="source"><option value="audit" @selected($filters['source'] !== 'ticket')>Audit sistem</option><option value="ticket" @selected($filters['source'] === 'ticket')>Aktivitas tiket</option></select></label>
                @elseif($filters['tab'] === 'queue')
                    <label>Sumber<select name="source"><option value="failed" @selected($filters['source'] !== 'pending')>Failed jobs</option><option value="pending" @selected($filters['source'] === 'pending')>Pending jobs</option></select></label>
                @elseif(in_array($filters['tab'], ['notifications','sync'], true))
                    <label>Status<select name="status"><option value="">Semua</option>
                        @foreach($filters['tab'] === 'sync' ? ['success','failed'] : ['queued','sending','provider_accepted','smtp_accepted','failed','unknown','provider_token_invalid','provider_rejected','provider_result_unknown','superseded','manual'] as $status)
                            <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ $status }}</option>
                        @endforeach
                    </select></label>
                @endif
                <div class="tte-monitor-actions"><button class="btn btn-primary" type="submit">Terapkan filter</button><a class="btn btn-outline" href="{{ route('admin.monitoring.index', ['tab' => $filters['tab']]) }}">Reset</a></div>
            </form>
        </section>

        @if($result['stats'])
            <section class="tte-monitor-stats">
                @foreach($result['stats'] as $label => $value)
                    <article class="card tte-monitor-stat"><p>{{ $label }}</p><strong>{{ number_format($value, 0, ',', '.') }}</strong></article>
                @endforeach
            </section>
        @endif
        @if($result['trend'])
            <section class="card tte-monitor-trend">
                <h2>Tren harian (snapshot)</h2>
                <div class="tte-monitor-trend-list">
                    @foreach(array_reverse($result['trend'], true) as $day => $count)
                        <div><span>{{ $day }}</span><progress max="{{ max($result['trend']) }}" value="{{ $count }}">{{ $count }}</progress><strong>{{ $count }}</strong></div>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="card tte-monitor-table-card">
            <div class="tte-monitor-table-heading">
                <div><h2>Daftar kejadian</h2><p class="small muted">{{ $result['notice'] ?: 'Data metadata saja. Detail sensitif tidak ditampilkan.' }}</p></div>
                @if($result['columns'])
                    <form action="{{ route('admin.monitoring.export') }}" method="post">
                        @csrf
                        @foreach($filters as $key => $value)
                            @unless($key === 'page')<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endunless
                        @endforeach
                        <button type="submit" class="btn btn-outline" title="Maksimal 1.000 baris; aktivitas ekspor dicatat">Ekspor CSV</button>
                    </form>
                @endif
            </div>
            @if($result['columns'])
                <div class="table-scroll tte-monitor-table-scroll" tabindex="0" aria-label="Daftar log dapat digulir">
                    <table class="tte-monitor-table">
                        <thead><tr>@foreach($result['columns'] as $label)<th>{{ $label }}</th>@endforeach<th>Aksi</th></tr></thead>
                        <tbody>
                            @forelse($result['rows'] as $row)
                                <tr>
                                    @foreach($result['columns'] as $key => $label)
                                        <td data-monitor-label="{{ $label }}">
                                            @if($key === 'request_id')
                                                <code class="tte-monitor-id">{{ $row[$key] }}</code>
                                            @elseif(in_array($key, ['http','level','status'], true))
                                                <span @class(['tte-monitor-badge','is-danger' => ($key === 'http' && is_int($row[$key]) && $row[$key] >= 500) || in_array($row[$key], ['error','failed'], true), 'is-good' => in_array($row[$key], ['success','provider_accepted','smtp_accepted'], true)])>{{ $row[$key] ?? '—' }}</span>
                                            @else
                                                {{ $row[$key] ?? '—' }}
                                            @endif
                                        </td>
                                    @endforeach
                                    <td><div class="tte-monitor-row-actions"><button type="button" class="btn btn-outline btn-small" data-monitor-detail>Detail</button>
                                        @if(isset($row['request_id']))<button type="button" class="btn btn-outline btn-small" data-monitor-copy="{{ $row['request_id'] }}" aria-label="Salin Request ID">Salin ID</button>@endif
                                    </div></td>
                                </tr>
                            @empty
                                <tr><td colspan="{{ count($result['columns']) + 1 }}">Belum ada data yang cocok. Coba ubah periode atau filter.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if(is_object($result['rows']))
                    <div class="tte-monitor-pagination">{{ $result['rows']->links() }}</div>
                @endif
                <p class="small muted">Ekspor dibatasi maksimal 1.000 baris sesuai filter. Aktivitas ekspor dicatat di Audit Log.</p>
            @else
                <p class="muted">Tidak ada detail yang tersedia untuk sumber ini.</p>
            @endif
        </section>
    @else
        <section class="card stack"><h2>Ringkasan operasional</h2><p class="muted">Indikator konfigurasi dan jumlah antrean bukan bukti bahwa scheduler, worker, SMTP, atau Fonnte sedang berjalan normal. Gunakan tab terkait untuk penelusuran detail.</p><a href="{{ route('admin.overview') }}" class="btn btn-outline">Kembali ke Dashboard</a></section>
    @endif

    <dialog id="tte-monitor-dialog" class="tte-monitor-dialog" aria-labelledby="tte-monitor-dialog-title">
        <header><h2 id="tte-monitor-dialog-title">Detail kejadian</h2><button type="button" class="btn btn-outline btn-small" data-monitor-close>Tutup</button></header>
        <dl id="tte-monitor-detail-fields"></dl>
        <p class="small muted">Metadata diagnostik. Payload, kredensial dan stack trace tidak ditampilkan.</p>
    </dialog>
    <p class="tte-monitor-feedback" id="tte-monitor-feedback" role="status" aria-live="polite" hidden></p>
</div>
@endsection
