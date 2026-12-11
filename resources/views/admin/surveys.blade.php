@extends ('layouts.app')
@section ('title', 'Hasil Survei Kepuasan')
@push ('page-styles')
    <link rel="stylesheet" href="{{ \App\Support\VersionedAsset::url('css/tte-survey.css') }}" />
    <link rel="stylesheet" href="{{ \App\Support\VersionedAsset::url('admin-overview/compact.css') }}" />
@endpush
@section ('content')
    <div class="tte-admin-compact tte-survey-admin-page">
        <div class="page-heading">
            <div>
                @include ('admin.evaluation-breadcrumb', ['currentPage' => 'Hasil Survei'])
                <h1>Survei Kepuasan Layanan TTE</h1>
                <p class="muted">Ringkasan masukan pemohon yang mengisi survei setelah penanganan tiket.</p>
            </div>
            <div class="tte-survey-admin-actions">
                <a href="{{ route('admin.templates.index') }}" class="btn btn-outline">Preset WhatsApp</a>
                <form method="POST" action="{{ route('admin.surveys.export') }}">
                    @csrf
                    <button type="submit" class="btn btn-primary">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m-5-5 5 5 5-5M4 16v4h16v-4"/></svg>
                        Unduh CSV
                    </button>
                </form>
            </div>
        </div>
        <div class="stat-grid survey-stat-grid">
            @foreach ([
                    'total' => 'Jumlah Respons',
                    'overall' => 'Kepuasan Umum',
                    'staff' => 'Pelayanan Petugas',
                    'clarity' => 'Kejelasan Informasi',
                    'speed' => 'Kecepatan Penanganan'
                ]
                as $key => $label)
                <div class="stat-card">
                    <div class="stat-name">{{ $label }}</div>
                    <div class="stat-number">
                        {{
                            $key === 'total'
                                ? (int) $summary->total
                                : ($summary->$key === null
                                    ? '-'
                                    : number_format((float) $summary->$key, 2, ',', '.'))
                        }}
                    </div>
                    <div class="stat-foot">
                        {{
                            $key === 'total'
                                ? 'Survei terkumpul'
                                : 'Skala 1–5'
                        }}
                    </div>
                </div>
            @endforeach
        </div>
        <section class="card mt">
            <h2>Rekap per Jenis Layanan</h2>
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>Jenis Layanan</th>
                            <th>Respons</th>
                            <th>Rata-rata Kepuasan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($perService as $service)
                            <tr>
                                <td>{{ $service->layanan }}</td>
                                <td>{{ $service->total }}</td>
                                <td>
                                    {{
                                        number_format(
                                            (float) $service->average,
                                            2,
                                            ',',
                                            '.',
                                        )
                                    }} / 5
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3">Belum ada tanggapan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        <section class="card mt">
            <h2>Masukan Pemohon</h2>
            <p class="small muted">Nama pengisi survei dan tanggapannya hanya dapat dilihat oleh administrator. Respons lama yang tidak mencatat nama ditampilkan sebagai "Belum dicatat".</p>
            <div class="table-scroll tte-survey-scroll">
                <table class="tte-survey-response-table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Nomor Tiket</th>
                            <th>Nama Pengisi Survei</th>
                            <th>Nilai</th>
                            <th>Saran / Masukan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($responses as $response)
                            <tr>
                                <td data-label="Waktu">
                                    {{
                                        $response->created_at
                                            ->timezone('Asia/Jakarta')
                                            ->format('d M Y H:i')
                                    }}
                                </td>
                                <td data-label="Nomor Tiket">
                                    {{
                                        $response->ticket?->ticket_number ??
                                            '-'
                                    }}
                                </td>
                                <td data-label="Nama Pengisi">
                                    {{
                                        $response->respondent_name ?:
                                            'Belum dicatat'
                                    }}
                                </td>
                                <td data-label="Nilai">
                                    <span class="tte-rating">{{ $response->overall_rating }}/5</span>
                                </td>
                                <td data-label="Saran / Masukan" class="survey-comment">
                                    {{ $response->feedback ?: '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">Belum ada survei yang masuk.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="pagination">{{ $responses->links() }}</div>
        </section>
    </div>
@endsection
