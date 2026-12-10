<!doctype html>
<html
    lang="id"
    data-theme="{{ request()->routeIs('login') || session('tte.theme') === 'dark' ? 'dark' : 'light' }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta
        name="theme-color"
        content="{{ request()->routeIs('login') || session('tte.theme') === 'dark' ? '#23272f' : '#f5f7fc' }}" />
    <meta name="tte-theme-endpoint" content="{{ route('theme.update', [], false) }}" />
    <title>
        @yield ('title', 'Layanan TTE')
        · TTE Ticketing
    </title>
    <link rel="icon" href="{{ \App\Support\VersionedAsset::url('favicon.ico') }}" sizes="any" />
    <link
        rel="icon"
        href="{{ \App\Support\VersionedAsset::url('favicon.svg') }}"
        type="image/svg+xml" />
    <link
        rel="icon"
        href="{{ \App\Support\VersionedAsset::url('favicon-32x32.png') }}"
        type="image/png"
        sizes="32x32" />
    <link
        rel="icon"
        href="{{ \App\Support\VersionedAsset::url('favicon-16x16.png') }}"
        type="image/png"
        sizes="16x16" />
    <link
        rel="apple-touch-icon"
        href="{{ \App\Support\VersionedAsset::url('apple-touch-icon.png') }}"
        sizes="180x180" />
    <link rel="manifest" href="{{ \App\Support\VersionedAsset::url('site.webmanifest') }}" />
    <link rel="stylesheet" href="{{ \App\Support\VersionedAsset::url('css/tte-app.css') }}" />
    @stack ('page-styles')
    <script src="{{ \App\Support\VersionedAsset::url('js/tte-app.js') }}" defer></script>
</head>

<body>
    {{-- TTE_UIUX_WARM_OLIVE_V180 --}}
    @auth
        {{-- Ikon SVG lokal. Tidak memerlukan CDN / webfont. --}}
        <svg class="tte-icon-sprite" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
            <symbol id="tte-ico-stats" viewBox="0 0 24 24">
                <rect x="3" y="3" width="18" height="18" rx="3" />
                <path d="M7 17v-5M12 17V7M17 17v-7" />
            </symbol>
            <symbol id="tte-ico-users" viewBox="0 0 24 24">
                <path d="M16 20v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                <circle cx="9" cy="7" r="4" />
                <path d="M22 20v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
            </symbol>
            <symbol id="tte-ico-report" viewBox="0 0 24 24">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" />
                <path d="M14 2v6h6M8 13h8M8 17h8" />
            </symbol>
            <symbol id="tte-ico-survey" viewBox="0 0 24 24">
                <rect x="4" y="3" width="16" height="18" rx="2" />
                <path d="m8 9 1.5 1.5L12 8M14 9h3M8 16h9" />
            </symbol>
            <symbol id="tte-ico-message" viewBox="0 0 24 24">
                <path
                    d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5 9 9 0 0 1-4-.95L3 21l1.95-5.5A9 9 0 0 1 4 11.5 8.5 8.5 0 0 1 12.5 3a8.5 8.5 0 0 1 8.5 8.5Z" />
                <path d="M8 11.5h9M8 15h6" />
            </symbol>
            <symbol id="tte-ico-ticket" viewBox="0 0 24 24">
                <path d="M4 5h16v5a2 2 0 0 0 0 4v5H4v-5a2 2 0 0 0 0-4V5Z" />
                <path d="M12 5v2M12 10v4M12 17v2" />
            </symbol>
            <symbol id="tte-ico-external" viewBox="0 0 24 24">
                <path d="M14 4h6v6M20 4l-9 9" />
                <path d="M20 13v5a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h5" />
            </symbol>
            <symbol id="tte-ico-profile" viewBox="0 0 24 24">
                <circle cx="12" cy="8" r="4" />
                <path d="M4 21v-2a8 8 0 0 1 16 0v2" />
            </symbol>
        </svg>
        <div class="shell tte-internal">
            <aside class="sidebar">
                <div class="tte-sidebar-head">
                    <a
                        href="{{ route('dashboard') }}"
                        class="brand"
                        aria-label="Dashboard TTE Ticketing">
                        <span
                            class="brand-icon"
                            aria-hidden="true"><img src="{{ \App\Support\VersionedAsset::url('favicon.svg') }}" alt="" width="42" height="42" /></span>
                        <span>TTE Ticketing<small>Layanan Sertifikat Elektronik</small></span>
                    </a>
                    <button
                        type="button"
                        class="tte-sidebar-toggle"
                        data-sidebar-toggle
                        aria-controls="tte-sidebar-menu"
                        aria-pressed="false"
                        aria-label="Perkecil menu samping"
                        title="Perkecil menu samping">
                        <svg class="tte-sidebar-toggle-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <rect x="3.5" y="4" width="17" height="16" rx="2" />
                            <path d="M9.5 4v16" />
                            <path class="tte-toggle-chevron" d="m15 9-3 3 3 3" />
                        </svg>
                    </button>
                </div>
                <button
                    type="button"
                    class="tte-mobile-menu-toggle"
                    data-menu-toggle
                    aria-controls="tte-sidebar-menu"
                    aria-expanded="false">
                    <span>Menu Navigasi</span><span aria-hidden="true" class="tte-menu-chevron">▾</span>
                </button>
                <div class="sidebar-group" id="tte-sidebar-menu">
                    <div class="nav-caption">WORKSPACE</div>
                    @if (auth()->user()->isAdmin())
                        <a class="nav-item {{ request()->routeIs('admin.overview') ? 'active' : '' }}"
                            href="{{ route('admin.overview') }}"
                            @if (request()->routeIs('admin.overview')) aria-current="page" @endif>
                            <svg class="nav-symbol" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="8" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/><rect x="13" y="13" width="8" height="8" rx="1.5"/></svg>
                            Dashboard</a>
                        <a
                            class="nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"
                            href="{{ route('admin.dashboard') }}"
                            ><svg class="nav-symbol" aria-hidden="true" focusable="false">
                                <use href="#tte-ico-stats" />
                            </svg>
                            Statistik Layanan</a>
                        <a
                            class="nav-item {{ request()->routeIs('admin.transfers.*') ? 'active' : '' }}"
                            href="{{ route('admin.transfers.index') }}"
                            @if (request()->routeIs('admin.transfers.*')) aria-current="page" @endif>
                            <svg class="nav-symbol" aria-hidden="true" focusable="false"><use href="#tte-ico-ticket" /></svg>
                            Pengalihan Tiket</a>
                        <a
                            class="nav-item {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}"
                            href="{{ route('admin.reports.tickets.index') }}"
                            ><svg class="nav-symbol" aria-hidden="true" focusable="false">
                                <use href="#tte-ico-report" />
                            </svg>
                            Laporan Tiket</a>
                        <a
                            class="nav-item {{ request()->routeIs('admin.surveys.*') ? 'active' : '' }}"
                            href="{{ route('admin.surveys.index') }}"
                            ><svg class="nav-symbol" aria-hidden="true" focusable="false">
                                <use href="#tte-ico-survey" />
                            </svg>
                            Hasil Survei</a>
                        <div class="nav-caption">MASTER DATA</div>
                        <a
                            class="nav-item {{ request()->routeIs('admin.verifiers.*') ? 'active' : '' }}"
                            href="{{ route('admin.verifiers.index') }}"
                            ><svg class="nav-symbol" aria-hidden="true" focusable="false">
                                <use href="#tte-ico-users" />
                            </svg>
                            Manajemen Verifikator</a>
                        <a
                            class="nav-item {{ request()->routeIs('admin.leaders.*') ? 'active' : '' }}"
                            href="{{ route('admin.leaders.index') }}">
                            <svg class="nav-symbol" aria-hidden="true" focusable="false"><use href="#tte-ico-users" /></svg>
                            Akun Pimpinan
                        </a>
                        <a
                            class="nav-item {{ request()->routeIs('admin.templates.*') ? 'active' : '' }}"
                            href="{{ route('admin.templates.index') }}"
                            ><svg class="nav-symbol" aria-hidden="true" focusable="false">
                                <use href="#tte-ico-message" />
                            </svg>
                            Preset WhatsApp</a>
                        <a class="nav-item {{ request()->routeIs('admin.automation.*') ? 'active' : '' }}" href="{{ route('admin.automation.index') }}"><svg class="nav-symbol" aria-hidden="true" focusable="false"><use href="#tte-ico-message" /></svg>Otomatisasi Layanan</a>
                        <div class="nav-caption">MONITORING</div>
                        <a class="nav-item {{ request()->routeIs('admin.monitoring.*') ? 'active' : '' }}"
                            href="{{ route('admin.monitoring.index') }}"
                            @if (request()->routeIs('admin.monitoring.*')) aria-current="page" @endif>
                            <svg class="nav-symbol" aria-hidden="true" focusable="false"><use href="#tte-ico-stats" /></svg>
                            Monitoring Sistem</a>
                    @elseif (auth()->user()->isLeader())
                        <a
                            class="nav-item {{ request()->routeIs('leader.dashboard') ? 'active' : '' }}"
                            href="{{ route('leader.dashboard') }}"
                            ><svg class="nav-symbol" aria-hidden="true"><use href="#tte-ico-stats" /></svg>Dashboard Pimpinan</a>
                    @else
                        <a
                            class="nav-item {{ request()->routeIs('tickets.*') ? 'active' : '' }}"
                            href="{{ route('tickets.index') }}"
                            ><svg class="nav-symbol" aria-hidden="true" focusable="false">
                                <use href="#tte-ico-ticket" />
                            </svg>
                            Antrean Tiket</a>
                    @endif
                    @unless (auth()->user()->isLeader())
                        <div class="nav-caption">LAYANAN PUBLIK</div>
                        <a
                            class="nav-item"
                            href="{{ route('public.form') }}"
                            target="_blank"
                            rel="noopener"
                            ><svg class="nav-symbol" aria-hidden="true" focusable="false">
                                <use href="#tte-ico-external" />
                            </svg>
                            Formulir Publik</a>
                    @endunless
                </div>
                <div class="sidebar-help">
                    <span class="mini-dot"></span><strong>Self-Claim Ticketing</strong>
                    <p>Permohonan dicatat secara transparan. Setiap tiket memiliki penanggung jawab.</p>
                </div>
            </aside>
            <main class="main">
                <header class="topbar tte-account-topbar">
                    <div class="tte-topbar-context">
                        <span>Workspace <span class="tte-crumb-divider" aria-hidden="true">/</span> <strong>@yield ('title', 'Layanan TTE')</strong></span>
                        <span class="topbar-date">{{
                            now('Asia/Jakarta')->translatedFormat(
                                'l, d F Y',
                            )
                        }}</span>
                    </div>
                    <div
                        class="tte-account-actions {{ request()->routeIs('public.form') ? 'tte-account-actions--request' : '' }}"
                        aria-label="Pengaturan akun">
                        @if (request()->routeIs('public.form'))
                            <div class="request-tracking-tools">
                                @include ('public.tracking-button')
                                @include ('layouts.theme-toggle')
                            </div>
                        @else
                            @include ('layouts.theme-toggle')
                        @endif
                        <a
                            href="{{ route('profile') }}"
                            class="tte-topbar-user tte-account-profile"
                            data-account-open="tte-profile-dialog"
                            aria-haspopup="dialog"
                            aria-controls="tte-profile-dialog"
                            aria-label="Pengaturan profil"
                            title="Pengaturan Profil">
                            <span class="avatar" data-account-avatar aria-hidden="true">{{
                                \Illuminate\Support\Str::upper(
                                    \Illuminate\Support\Str::substr(auth()->user()->initials ?: auth()->user()->name, 0, 2),
                                )
                            }}</span>
                            <span class="tte-account-user-copy"><strong data-account-name>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->role_label }}</small></span>
                            <svg class="tte-account-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                <path d="m9 4 .6-2h4.8l.6 2 2 .9 2.1-.5 2.4 4.2-1.5 1.5v2.3l1.5 1.5-2.4 4.2-2.1-.5-2 .9-.6 2H9l-.6-2-2-.9-2.1.5-2.4-4.2 1.5-1.5v-2.3L1.9 8.6l2.4-4.2 2.1.5Z" />
                                <circle cx="12" cy="11.2" r="3" />
                            </svg>
                        </a>
                        <form
                            method="post"
                            action="{{ route('logout') }}"
                            class="tte-topbar-logout"
                            data-account-logout>
                            @csrf
                            <button
                                type="submit"
                                class="tte-account-logout-button"
                                aria-label="Keluar Sistem"
                                title="Keluar Sistem"
                                aria-haspopup="dialog"
                                aria-controls="tte-logout-dialog">
                                <svg class="tte-account-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M10 4H4v16h6M10 12h11m-4-4 4 4-4 4" /></svg>
                                <span>Keluar</span>
                            </button>
                        </form>
                    </div>
                </header>
                @include ('auth.account-dialogs', ['user' => auth()->user()])
                <div class="content" id="tte-scroll-content" data-tte-scroll-pane tabindex="0" aria-label="Konten utama">
                    @if (session('success'))
                        <div class="alert success" role="status">{{ session('success') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="alert error" role="alert">
                            <strong>Mohon periksa kembali:</strong>
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    @yield ('content')
                </div>
                @include ('layouts.footer')
            </main>
        </div>
    @else
        <div class="tte-guest-shell">
            <header class="tte-guest-header">
                <div class="tte-guest-brand">
                    <img src="{{ \App\Support\VersionedAsset::url('favicon.svg') }}" alt="" width="32" height="32" />
                    <span>TTE Ticketing · Diskominfo Subang</span>
                </div>
                @unless (request()->routeIs('login'))
                    <div class="tte-guest-tools {{ request()->routeIs('public.form') ? 'tte-guest-tools--request' : '' }}">
                        @if (request()->routeIs('public.form'))
                            @include ('public.tracking-button')
                        @endif
                        @include ('layouts.theme-toggle')
                    </div>
                @endunless
            </header>
            <div class="tte-guest-scroll" id="tte-scroll-content" data-tte-scroll-pane tabindex="0" aria-label="Konten utama">
        @if (request()->routeIs('login'))
        <main class="auth-page tte-login-page">
            @include ('auth.login-brand')
            <div class="tte-login-panel">
                <div class="tte-login-content">
                    @if (session('success'))
                        <div class="alert success" role="status">{{ session('success') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="alert error" role="alert">
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    @yield ('content')
                </div>
            </div>
        </main>
        @else
        <main class="auth-page {{ request()->routeIs('public.*') ? 'public-auth-page' : '' }}">
            @if (session('success'))
                <div class="alert success" role="status">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert error" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @yield ('content')
        </main>
        @endif
            </div>
            @include ('layouts.footer')
        </div>
    @endauth
    <button
        type="button"
        class="tte-back-to-top"
        data-tte-back-top
        aria-label="Kembali ke atas"
        title="Kembali ke atas"
        hidden>
        {{-- TTE_UI_HOTFIX_CONTRAST_ARROW_V2 --}}
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor"
            stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"
            aria-hidden="true" focusable="false">
            <path d="M12 19V5m-6 6 6-6 6 6" />
        </svg>
    </button>
    <div id="clipboard-status" class="clipboard-status" role="status" aria-live="polite"></div>
</body>
</html>
