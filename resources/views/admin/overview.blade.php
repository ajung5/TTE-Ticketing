@extends ('layouts.app')
@section ('title', 'Dashboard')
@push ('page-styles')
    <link rel="stylesheet" href="{{ \App\Support\VersionedAsset::url('admin-overview/overview.css') }}">
@endpush
@section ('content')
<div class="tte-overview">
    <div class="page-heading">
        <div><div class="eyebrow">OVERVIEW / ADMINISTRATOR</div><h1>Dashboard</h1>
            <p class="muted">Pantau aktivitas permohonan dan antrean layanan hari ini.</p></div>
        <a class="btn btn-outline" href="{{ route('admin.dashboard') }}">Statistik Layanan</a>
    </div>
    <section class="tte-overview-kpis" aria-label="Ringkasan operasional">
        @foreach ([
            ['Masuk hari ini', $todayCounts['incoming'], 'Tanggal pengajuan · WIB'],
            ['Selesai hari ini', $todayCounts['completed'], 'Tanggal penyelesaian · WIB'],
            ['Belum diambil', $statuses[0]['count'], 'Seluruh antrean terbuka'],
            ['Sedang diproses', $statuses[1]['count'], $waitingApplicant . ' menunggu tindakan pemohon']
        ] as [$label, $value, $description])
            <article class="card tte-overview-kpi">
                <span>{{ $label }}</span><strong>{{ number_format($value, 0, ',', '.') }}</strong><small>{{ $description }}</small>
            </article>
        @endforeach
    </section>
    <div class="tte-overview-charts">
        <section class="card tte-overview-chart" aria-labelledby="tte-overview-trend-title" id="tte-overview-trend">
            <div class="tte-overview-chart-head">
                <div><h2 id="tte-overview-trend-title">Tren tiket</h2><p class="muted small">Masuk dan selesai per hari · WIB</p></div>
                <nav class="tte-overview-range" aria-label="Rentang grafik">
                    @foreach ([7, 30] as $range)
                        <a href="{{ route('admin.overview', ['days' => $range]) }}" @if($days === $range) aria-current="page" @endif>{{ $range }} hari</a>
                    @endforeach
                </nav>
            </div>
            <div class="tte-overview-legend"><span><i class="incoming"></i> Masuk</span><span><i class="completed"></i> Selesai</span></div>
            @if (array_sum(array_column($trend, 'incoming')) + array_sum(array_column($trend, 'completed')) === 0)
                <p class="muted small">Belum ada aktivitas pada periode ini.</p>
            @endif
            <div class="tte-overview-scroll" tabindex="0" aria-label="Grafik tiket, dapat digulir mendatar">
                <div class="tte-overview-bars" style="--days:{{ $days }}">
                    @foreach ($trend as $point)
                        <div class="tte-overview-day" role="group" aria-label="{{ $point['date'] }}: {{ $point['incoming'] }} masuk, {{ $point['completed'] }} selesai">
                            <div class="tte-overview-bar-pair" aria-hidden="true">
                                @foreach (['incoming', 'completed'] as $metric)
                                    <div class="tte-overview-bar-lane">
                                        <div class="tte-overview-bar {{ $metric }}" style="--value:{{ $point[$metric] / $peak * 100 }}%"><span>{{ $point[$metric] }}</span></div>
                                    </div>
                                @endforeach
                            </div>
                            <small>{{ $point['label'] }}</small>
                        </div>
                    @endforeach
                </div>
            </div>
            <p class="muted small">Total periode: {{ array_sum(array_column($trend, 'incoming')) }} masuk · {{ array_sum(array_column($trend, 'completed')) }} selesai.</p>
        </section>
        <section class="card tte-overview-chart" aria-labelledby="tte-overview-status-title">
            <h2 id="tte-overview-status-title">Status permohonan</h2><p class="small muted">Snapshot seluruh tiket saat ini</p>
            <strong class="tte-overview-total">{{ number_format($total, 0, ',', '.') }} <small>tiket</small></strong>
            <div class="tte-overview-status-list">
                @foreach ($statuses as $status)
                    @php($percentage = $total ? $status['count'] / $total * 100 : 0)
                    <div>
                        <div class="tte-overview-status-label"><span>{{ $status['label'] }}</span><strong>{{ number_format($status['count'], 0, ',', '.') }} · {{ number_format($percentage, 1, ',', '.') }}%</strong></div>
                        <progress value="{{ $status['count'] }}" max="{{ max(1, $total) }}" aria-label="{{ $status['label'] }}"></progress>
                    </div>
                @endforeach
            </div>
        </section>
    </div>
    <section class="card tte-overview-attention" aria-labelledby="tte-overview-attention-title">
        <div><h2 id="tte-overview-attention-title">Butuh perhatian</h2><p class="small muted">Melewati ambang {{ $attention['hours'] }} jam. Indikator operasional, bukan SLA.</p></div>
        <div class="tte-overview-attention-grid">
            @foreach (['waiting' => 'Belum diambil', 'idle' => 'Diproses tanpa pembaruan'] as $key => $label)
                <a href="{{ route('admin.dashboard', ['attention' => $key]) }}#attention-list"><strong>{{ $attention[$key] }}</strong><span>{{ $label }} &rsaquo;</span></a>
            @endforeach
        </div>
    </section>
</div>
@endsection
