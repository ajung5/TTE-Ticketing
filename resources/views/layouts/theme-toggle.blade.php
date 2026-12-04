<button
    type="button"
    class="tte-theme-toggle"
    data-theme-toggle
    role="switch"
    aria-checked="{{ session('tte.theme') === 'dark' ? 'true' : 'false' }}"
    aria-label="Tema gelap"
    title="{{ session('tte.theme') === 'dark' ? 'Aktifkan tema terang' : 'Aktifkan tema gelap' }}"
    hidden>
    <svg class="tte-theme-icon tte-theme-moon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
        <path d="M20.96 17.72A10 10 0 0 1 9.73 3.49a.9.9 0 0 0-1.36-1.30A10 10 0 1 0 20.96 17.72Z" />
    </svg>
    <svg class="tte-theme-icon tte-theme-sun" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
        <circle cx="12" cy="12" r="4" />
        <path d="M12 2v2m0 16v2M2 12h2m16 0h2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42" />
    </svg>
    <span class="tte-theme-switch" aria-hidden="true"></span>
</button>
