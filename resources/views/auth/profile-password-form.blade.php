<form
    method="POST"
    class="stack"
    @if ($profileModal ?? false) data-account-form="password" @endif
    action="{{ route('profile.password') }}">
    @if ($profileModal ?? false)
        <div
            class="tte-account-feedback"
            data-account-feedback
            role="status"
            aria-live="polite"
            tabindex="-1"
            hidden></div>
    @endif
    @csrf

    <div class="form-field">
        <label for="{{ $profilePrefix ?? '' }}current_password">Password Saat Ini</label>
        <input
            id="{{ $profilePrefix ?? '' }}current_password"
            type="password"
            name="current_password"
            autocomplete="current-password"
            required />
    </div>

    <div class="form-field">
        <label for="{{ $profilePrefix ?? '' }}new_password">Password Baru</label>
        <input
            id="{{ $profilePrefix ?? '' }}new_password"
            type="password"
            name="password"
            minlength="12"
            autocomplete="new-password"
            required />
    </div>

    <div class="form-field">
        <label for="{{ $profilePrefix ?? '' }}password_confirmation"
            >Konfirmasi Password Baru</label>
        <input
            id="{{ $profilePrefix ?? '' }}password_confirmation"
            type="password"
            name="password_confirmation"
            minlength="12"
            autocomplete="new-password"
            required />
    </div>

    <p class="small muted">Minimal 12 karakter, menggunakan huruf besar, huruf kecil, dan angka.</p>

    <button class="btn btn-primary" type="submit">Perbarui Password</button>
</form>
