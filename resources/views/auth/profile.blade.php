@extends ('layouts.app')

@section ('title', 'Profil Akun')

@section ('content')
    <div class="page-heading">
        <div>
            <div class="eyebrow">AKUN SAYA</div>
            <h1>Profil &amp; Password</h1>
            <p class="muted">Kelola informasi profil dan keamanan akun Anda.</p>
        </div>
    </div>

    <div class="columns">
        {{-- INFORMASI PROFIL --}}
        <section class="card">
            <h2>Informasi Profil</h2>

            @include ('auth.profile-information-form')
        </section>

        {{-- GANTI PASSWORD --}}
        <section class="card">
            <h2>Ganti Password Saya</h2>

            @include ('auth.profile-password-form')
        </section>
    </div>
@endsection
