<dialog
    id="tte-profile-dialog"
    class="tte-account-dialog"
    aria-labelledby="tte-profile-title"
    data-account-dialog>
    <div class="tte-account-dialog-heading">
        <div>
            <h2 id="tte-profile-title">Profil &amp; Password</h2>
            <p class="small muted">Kelola informasi dan keamanan akun Anda.</p>
        </div>
        <button
            type="button"
            class="tte-account-close"
            data-account-close
            aria-label="Tutup pengaturan profil">
            ×
        </button>
    </div>
    <div class="tte-account-dialog-body">
        <details class="tte-account-section" name="tte-account-section" open>
            <summary>Informasi Profil</summary>
            @include ('auth.profile-information-form', ['profilePrefix' => 'modal-', 'profileModal' => true])
        </details>
        <details class="tte-account-section" name="tte-account-section">
            <summary>Ganti Password</summary>
            @include ('auth.profile-password-form', ['profilePrefix' => 'modal-', 'profileModal' => true])
        </details>
    </div>
</dialog>
<dialog
    id="tte-logout-dialog"
    class="tte-account-dialog tte-account-dialog--small"
    aria-labelledby="tte-logout-title"
    aria-describedby="tte-logout-description"
    data-account-dialog>
    <div class="tte-account-dialog-heading">
        <h2 id="tte-logout-title">Keluar dari sistem?</h2>
        <button
            type="button"
            class="tte-account-close"
            data-account-close
            aria-label="Tutup konfirmasi keluar">
            ×
        </button>
    </div>
    <div class="tte-account-dialog-body">
        <p id="tte-logout-description">Anda perlu login kembali untuk mengakses layanan. Pastikan perubahan pada halaman ini sudah disimpan.</p>
        <div class="tte-account-dialog-actions">
            <button type="button" class="btn btn-outline" data-account-close autofocus>
                Batal
            </button>
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn tte-account-confirm-logout">Ya, Keluar</button>
            </form>
        </div>
    </div>
</dialog>
