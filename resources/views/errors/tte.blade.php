<!doctype html>
<html lang="id" data-theme="{{ $theme }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="robots" content="noindex, nofollow" />
    <meta name="referrer" content="no-referrer" />
    <title>{{ $page['status'] }} — {{ $page['name'] }} | TTE-Ticketing</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml" />
    <link rel="stylesheet" href="/errors/tte.css" />
    <script defer src="/errors/tte.js"></script>
</head>
<body>
    <header class="tte-error-header">
        <div class="tte-error-brand">
            <img src="/favicon.svg" width="44" height="44" alt="Logo TTE-Ticketing" />
            <div><strong>TTE-Ticketing</strong><small>Diskominfo Kabupaten Subang</small></div>
        </div>
        <button
            type="button"
            class="tte-error-theme"
            id="tte-error-theme"
            aria-label="Ganti tema"
            title="Ganti tema">
            <svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.7">
                <path class="moon" d="M20 15A9 9 0 0 1 9 4a9 9 0 1 0 11 11Z" />
                <g class="sun">
                    <circle cx="12" cy="12" r="4" />
                    <path d="M12 1v3m0 16v3M1 12h3m16 0h3M4 4l2 2m12 12 2 2M4 20l2-2M18 6l2-2" />
                </g>
            </svg>
        </button>
    </header>
    <main class="tte-error-main">
        <article class="tte-error-card" aria-labelledby="tte-error-title">
            <div class="tte-error-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24">
                    @switch ($page['icon'])
                        @case ('lock')
                            <rect x="5" y="10" width="14" height="11" rx="2"
                            /><path d="M8 10V7a4 4 0 0 1 8 0v3M12 15v2" />
                            @break
                        @case ('search')
                            <circle cx="10.5" cy="10.5" r="6.5"
                            /><path d="m16 16 5 5M8.5 10.5h4" />
                            @break
                        @case ('clock')
                            <circle cx="12" cy="12" r="9"
                            /><path d="M12 7v5l3 2" />
                            @break
                        @case ('refresh')
                            <path
                                d="M20 7v5h-5M4 17v-5h5M4 12a8 8 0 0 1 13-6l3 6M20 12a8 8 0 0 1-13 6l-3-6" />
                            @break
                        @case ('tools')
                            <path
                                d="M14 6a5 5 0 0 0-6 6L3 17l4 4 5-5a5 5 0 0 0 6-6l-3 3-4-4 3-3Z" />
                            @break
                        @case ('compass')
                            <circle cx="12" cy="12" r="10" />
                            <polygon
                                points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76" />
                            @break
                        @default
                            <path d="M12 3 2 20h20L12 3Z"
                            /><path d="M12 9v4m0 3v.1" />
                    @endswitch
                </svg>
            </div>
            <p class="tte-error-status">{{ $page['status'] }}</p>
            <p class="tte-error-kicker">{{ $page['name'] }}</p>
            <h1 id="tte-error-title">{{ $page['title'] }}</h1>
            <p class="tte-error-description">{{ $page['description'] }}</p>
            <div class="tte-error-actions">
                <a class="tte-error-primary" href="{{ $page['href'] }}">{{ $page['action'] }}</a>
                @if ($page['href'] !== '/')
                    <a class="tte-error-secondary" href="/">Ke halaman utama</a>
                @else
                    <a class="tte-error-secondary" id="tte-error-back" href="/permohonan"
                        >Kembali</a>
                @endif
            </div>
            <div class="tte-error-reference">
                <div>
                    <small>Kode error · ID referensi</small><code id="tte-error-reference">{{ $page['code'] }} · {{ $requestId }}</code>
                </div>
                <button
                    type="button"
                    class="tte-error-copy"
                    id="tte-error-copy"
                    aria-label="Salin kode error dan ID referensi"
                    title="Salin referensi">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <rect x="8" y="8" width="12" height="12" rx="2" />
                        <path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2" />
                    </svg>
                </button>
            </div>
            <p class="tte-error-helper">Masih terkendala? Sampaikan kode referensi ini ke admin layanan.</p>
            <p class="tte-error-feedback" id="tte-error-feedback" role="status" aria-live="polite"></p>
        </article>
    </main>
    <footer class="tte-error-footer">
        Pemerintah Daerah Kabupaten Subang · Dinas Komunikasi dan Informatika
    </footer>
</body>
</html>
