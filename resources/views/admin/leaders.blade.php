@extends ('layouts.app')
@section ('title', 'Akun Pimpinan')
@section ('content')
    <div class="page-heading">
        <div>
            <div class="eyebrow">ADMIN / MANAJEMEN AKUN</div>
            <h1>Akun Pimpinan</h1>
            <p class="muted">Pimpinan dapat melihat dashboard monitoring dan mengelola profilnya sendiri.</p>
        </div>
        <span class="pill pill-blue">{{ $leaders->total() }} akun aktif</span>
    </div>
    <details class="card tte-collapsible" @if ($errors->any()) open @endif>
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
                        value="{{ old('name') }}"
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
                        value="{{ old('email') }}"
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
                    </tr>
                </thead>
                <tbody>
                    @forelse ($leaders as $leader)
                        <tr>
                            <td>{{ $leader->name }}</td>
                            <td>{{ $leader->email }}</td>
                            <td><span class="pill pill-neutral">Dashboard &amp; Profil</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="empty">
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
@endsection
