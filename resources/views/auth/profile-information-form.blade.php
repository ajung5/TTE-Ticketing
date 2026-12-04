<form
    method="POST"
    action="{{ route('profile.update') }}"
    class="stack"
    @if ($profileModal ?? false) data-account-form="profile" @endif>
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
    @method ('PATCH')

    <div class="form-field">
        <label for="{{ $profilePrefix ?? '' }}profile-name">Nama Lengkap</label>
        <input
            id="{{ $profilePrefix ?? '' }}profile-name"
            type="text"
            name="name"
            data-profile-field="name"
            value="{{ ($profileModal ?? false) ? $user->name : old('name', $user->name) }}"
            minlength="3"
            maxlength="255"
            autocomplete="name"
            required />
    </div>

    <div class="form-field">
        <label for="{{ $profilePrefix ?? '' }}profile-email">Email</label>
        <input
            id="{{ $profilePrefix ?? '' }}profile-email"
            type="email"
            name="email"
            data-profile-field="email"
            value="{{ ($profileModal ?? false) ? $user->email : old('email', $user->email) }}"
            maxlength="255"
            autocomplete="email"
            required />
    </div>

    <div class="form-field">
        <label for="{{ $profilePrefix ?? '' }}profile-initials">Inisial</label>
        <input
            id="{{ $profilePrefix ?? '' }}profile-initials"
            type="text"
            name="initials"
            data-profile-field="initials"
            value="{{ ($profileModal ?? false) ? $user->initials : old('initials', $user->initials) }}"
            maxlength="12"
            placeholder="Contoh: Aj. 01 / TTE"
            autocomplete="off" />
    </div>

    <div class="form-field">
        <label for="{{ $profilePrefix ?? '' }}profile-role">Peran</label>
        <input
            id="{{ $profilePrefix ?? '' }}profile-role"
            type="text"
            value="{{ $user->role_label }}"
            readonly
            aria-readonly="true" />
    </div>

    <div class="form-field">
        <label for="{{ $profilePrefix ?? '' }}profile-current-password">Password Saat Ini</label>
        <input
            id="{{ $profilePrefix ?? '' }}profile-current-password"
            type="password"
            name="current_password"
            autocomplete="current-password"
            placeholder="Wajib jika mengubah email" />
    </div>

    <p class="small muted">Nama lengkap dan inisial dapat diubah langsung. Inisial bebas maksimal 12 karakter (tanpa baris baru) dan dapat digunakan pada tanda tangan preset WhatsApp. Untuk mengubah email login, masukkan password saat ini. Gunakan email baru saat login berikutnya.</p>

    <button type="submit" class="btn btn-primary">Simpan Perubahan Profil</button>
</form>
