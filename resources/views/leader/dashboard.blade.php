@extends ('layouts.app')
@section ('title', 'Dashboard Pimpinan')
@section ('content')
    <div class="page-heading">
        <div>
            <div class="eyebrow">PEMANTAUAN LAYANAN</div>
            <h1>Dashboard Pimpinan</h1>
            <p class="muted">{{ $period['label'] }}</p>
        </div>
    </div>
    <section class="card">
        <form
            method="get"
            action="{{ route('leader.dashboard') }}"
            class="tte-period-filter"
            id="leader-period-form">
            <label>Periode<select name="period" id="leader-period">
                    @foreach ([
                            'day' => 'Harian',
                            'week' => 'Mingguan',
                            'month' => 'Bulanan',
                            'year' => 'Tahunan',
                            'custom' => 'Custom'
                        ]
                        as $value => $label)
                        <option value="{{ $value }}" @selected ($period['type'] === $value)>
                            {{ $label }}
                        </option>
                    @endforeach</select></label>
            <label data-periods="day week"
                >Tanggal acuan<input
                    type="date"
                    name="date"
                    value="{{ request('date', now('Asia/Jakarta')->toDateString()) }}"
            /></label>
            <label data-periods="month"
                >Bulan<input
                    type="month"
                    name="month"
                    value="{{ request('month', now('Asia/Jakarta')->format('Y-m')) }}"
            /></label>
            <label data-periods="year"
                >Tahun<input
                    type="number"
                    min="2020"
                    max="2100"
                    name="year"
                    value="{{ request('year', now('Asia/Jakarta')->year) }}"
            /></label>
            <label data-periods="custom"
                >Dari<input
                    type="date"
                    name="from"
                    value="{{ request('from', $period['start']->toDateString()) }}"
            /></label>
            <label data-periods="custom"
                >Sampai<input
                    type="date"
                    name="to"
                    value="{{ request('to', $period['end']->subDay()->toDateString()) }}"
            /></label>
            <button type="submit" class="btn btn-primary">Terapkan</button>
        </form>
        <p class="small muted">Minggu dihitung Senin–Minggu. Custom maksimal 366 hari. Semua batas waktu memakai WIB; data simulasi tidak dihitung.</p>
    </section>
    <div class="tte-monitor-stats">
        @foreach ([
                'incoming' => 'Tiket masuk pada periode',
                'completed' => 'Diselesaikan pada periode',
                'active_now' => 'Beban aktif saat ini'
            ]
            as $key => $label)
            <section class="card">
                <span class="muted">{{ $label }}</span><strong class="tte-monitor-number">{{
                    number_format(
                        $summary[$key],
                        0,
                        ',',
                        '.',
                    )
                }}</strong>
            </section>
        @endforeach
    </div>
    <div class="tte-monitor-grid">
        <section class="card">
            <h2>Status tiket yang masuk</h2>
            <p class="small muted">Status terkini untuk tiket yang dibuat dalam periode terpilih.</p>
            @foreach ([
                    'open' => 'Baru',
                    'progress' => 'Diproses',
                    'done' => 'Selesai',
                    'returned' => 'Perlu pengajuan ulang'
                ]
                as $key => $label)
                <div class="tte-metric-row">
                    <span>{{ $label }}</span><strong>{{ $summary[$key] }}</strong>
                </div>
            @endforeach
        </section>
        <section class="card">
            <h2>Komposisi layanan</h2>
            @forelse ($services as $service)
                <div class="tte-metric-row">
                    <span>{{ $service->layanan }}</span><strong>{{ $service->total }}</strong>
                </div>
            @empty
                <p class="muted">Belum ada tiket pada periode ini.</p>
            @endforelse
        </section>
    </div>
    <section class="card">
        <h2>Tren tiket masuk</h2>
        <div class="tte-trend" role="list" aria-label="Jumlah tiket masuk per interval">
            @foreach ($trend as $label => $total)
                <div class="tte-trend-item" role="listitem">
                    <span>{{ $label }}</span>
                    <div class="tte-trend-track">
                        <div
                            style="width: {{ max($trend) > 0 ? round($total/max($trend)*100,2) : 0 }}%"></div>
                    </div>
                    <strong>{{ $total }}</strong>
                </div>
            @endforeach
        </div>
    </section>
    <section class="card">
        <h2>Performa verifikator</h2>
        <p class="small muted">Selesai dan pengajuan ulang dihitung pada periode terpilih; beban aktif menunjukkan kondisi saat ini.</p>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Verifikator</th>
                        <th>Penugasan</th>
                        <th>Selesai</th>
                        <th>Pengajuan ulang</th>
                        <th>Aktif sekarang</th>
                        <th>Rata-rata penanganan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($performance as $row)
                        <tr>
                            <td>
                                {{ $row['name'] }}
                                @if ($row['inactive'])
                                    <small>(Nonaktif)</small>
                                @endif
                            </td>
                            <td>{{ $row['claimed'] }}</td>
                            <td>{{ $row['completed'] }}</td>
                            <td>{{ $row['returned'] }}</td>
                            <td>{{ $row['active'] }}</td>
                            <td>
                                {{
                                    $row['timed']
                                        ? number_format($row['seconds'] / $row['timed'] / 3600, 1, ',', '.') . ' jam'
                                        : '—'
                                }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">Belum ada verifikator.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <details class="tte-metric-definition">
            <summary>Cara membaca statistik</summary>
            <p class="small muted">Penugasan memakai waktu klaim terakhir dan pemegang tiket saat ini. Tiket yang dialihkan diatribusikan ke pemegang terakhir. Selesai memakai tanggal penyelesaian, termasuk tiket yang masuk sebelum periode ini. Pengajuan ulang memakai petugas yang melakukan tindakan. Rata-rata penanganan adalah waktu kalender dari klaim terakhir sampai selesai, termasuk akhir pekan dan waktu menunggu pemohon; bukan ukuran SLA atau jam kerja. Durasi tanpa waktu klaim valid tidak dihitung.</p>
        </details>
    </section>
@endsection
