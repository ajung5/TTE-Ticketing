@extends ('layouts.app')
@section ('title', 'Akun Pimpinan')
@section ('content')
    <div class="page-heading">
        <div>
            <div class="eyebrow">ADMIN / MANAJEMEN AKUN</div>
            <h1>Akun Pimpinan</h1>
            <p class="muted">Kelola profil akun pimpinan. Pimpinan tetap dapat melihat dashboard monitoring dan mengelola profilnya sendiri.</p>
        </div>
        <span class="pill pill-blue">{{ $leaders->total() }} akun aktif</span>
    </div>
    <details class="card tte-collapsible" @if ($errors->any() && !old('_leader_edit_id')) open @endif>
        <summary class="section-heading tte-disclosure-heading">
            <h2>Tambah Akun Pimpinan</h2>
        </summary>
        <form
            method="post"
            action="{{ route('admin.leaders.store') }}"
            class="stack"
            autocomplete="off">
            @csrf
            <div class="tte-leader-form-grid">
                <label for="leader-name"
                    >Nama lengkap
                    <input
                        id="leader-name"
                        name="name"
                        value="{{ old('_leader_edit_id') ? '' : old('name') }}"
                        required
                        minlength="3"
                        maxlength="160"
                        autocomplete="off" />
                </label>
                <label for="leader-email"
                    >Email akun
                    <input
                        id="leader-email"
                        type="email"
                        name="email"
                        value="{{ old('_leader_edit_id') ? '' : old('email') }}"
                        required
                        maxlength="255"
                        autocomplete="off" />
                </label>
                <label for="leader-password"
                    >Password awal
                    <input
                        id="leader-password"
                        type="password"
                        name="password"
                        required
                        minlength="12"
                        autocomplete="new-password"
                        aria-describedby="leader-password-help" />
                </label>
                <label for="leader-password-confirmation"
                    >Konfirmasi password
                    <input
                        id="leader-password-confirmation"
                        type="password"
                        name="password_confirmation"
                        required
                        minlength="12"
                        autocomplete="new-password" />
                </label>
            </div>
            <p class="small muted" id="leader-password-help">Minimal 12 karakter, berisi huruf besar, huruf kecil, angka, dan simbol. Pimpinan dapat mengganti password melalui Profil setelah login.</p>
            <button type="submit" class="btn btn-primary">Tambah Akun Pimpinan</button>
        </form>
    </details>
    <section class="card mt">
        <div class="section-heading"><h2>Pimpinan Aktif</h2></div>
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Akses</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($leaders as $leader)
                        <tr>
                            <td>{{ $leader->name }}</td>
                            <td>{{ $leader->email }}</td>
                            <td><span class="pill pill-neutral">Dashboard &amp; Profil</span></td>
                            <td><button type="button" class="btn btn-outline btn-small" data-open-dialog="tte-edit-leader-{{ $leader->id }}">Edit Profil</button></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="empty">
                                Belum ada akun pimpinan. Gunakan tombol Tambah Akun Pimpinan di
                                atas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $leaders->links() }}
    </section>
    @foreach ($leaders as $leader)
        @php($editing = (string) old('_leader_edit_id') === (string) $leader->id)
        <dialog class="tte-verifier-dialog" id="tte-edit-leader-{{ $leader->id }}"
            aria-labelledby="tte-edit-leader-title-{{ $leader->id }}" @if($editing && $errors->any()) data-auto-open @endif>
            <div class="tte-dialog-heading">
                <div>
                    <h2 id="tte-edit-leader-title-{{ $leader->id }}">Edit Profil Pimpinan</h2>
                    <p class="small muted">{{ $leader->name }}</p>
                </div>
                <button type="button" class="btn btn-outline btn-small" data-close-dialog>Tutup</button>
            </div>
            <form method="post" action="{{ route('admin.leaders.update', ['leader' => $leader, 'page' => $leaders->currentPage()]) }}" class="stack" autocomplete="off">
                @csrf
                @method ('PUT')
                <input type="hidden" name="_leader_edit_id" value="{{ $leader->id }}" />
                <div class="tte-leader-form-grid">
                    <label for="edit-leader-name-{{ $leader->id }}">Nama lengkap
                        <input id="edit-leader-name-{{ $leader->id }}" name="name" type="text"
                            value="{{ $editing && is_string(old('name')) ? old('name') : $leader->name }}"
                            required minlength="3" maxlength="160" />
                        @if($editing) @error('name') <span class="small" role="alert">{{ $message }}</span> @enderror @endif
                    </label>
                    <label for="edit-leader-email-{{ $leader->id }}">Email akun
                        <input id="edit-leader-email-{{ $leader->id }}" name="email" type="email"
                            value="{{ $editing && is_string(old('email')) ? old('email') : $leader->email }}"
                            required maxlength="255" />
                        @if($editing) @error('email') <span class="small" role="alert">{{ $message }}</span> @enderror @endif
                    </label>
                    <label for="edit-leader-initials-{{ $leader->id }}">Inisial (opsional)
                        <input id="edit-leader-initials-{{ $leader->id }}" name="initials" type="text"
                            value="{{ $editing ? (is_string(old('initials')) ? old('initials') : '') : $leader->initials }}"
                            maxlength="12" />
                        @if($editing) @error('initials') <span class="small" role="alert">{{ $message }}</span> @enderror @endif
                    </label>
                </div>
                <p class="small muted">Kosongkan kedua kolom password jika hanya mengubah profil. Password baru minimal 12 karakter, dengan huruf besar, huruf kecil, angka, dan simbol.</p>
                <div class="tte-leader-form-grid">
                    <label for="edit-leader-password-{{ $leader->id }}">Password baru (opsional)
                        <input id="edit-leader-password-{{ $leader->id }}" type="password" name="password"
                            minlength="12" autocomplete="new-password" placeholder="Kosongkan jika tidak diganti" />
                        @if($editing) @error('password') <span class="small" role="alert">{{ $message }}</span> @enderror @endif
                    </label>
                    <label for="edit-leader-password-confirmation-{{ $leader->id }}">Konfirmasi password baru
                        <input id="edit-leader-password-confirmation-{{ $leader->id }}" type="password" name="password_confirmation"
                            minlength="12" autocomplete="new-password" />
                    </label>
                </div>
                <p class="small muted">Hak akses tetap. Jika email atau password diubah, token login tersimpan dan tautan reset lama dibatalkan.</p>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </form>
        </dialog>
    @endforeach
@endsection
