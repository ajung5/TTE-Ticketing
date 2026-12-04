<!doctype html>
<html lang="id">
<body>
    <h1>Permohonan TTE tercatat</h1>
    <p>Nomor tiket: <strong>{{ $receipt['ticket_number'] }}</strong></p>
    <p>Layanan: {{ $receipt['service'] }}</p>
    <p><a href="{{ $receipt['tracking_url'] }}">Lacak status permohonan</a></p>
    <p>Masukkan nomor tiket dan email/NIP/NIK pemohon. Simpan nomor tiket ini.</p>
    <p>Diskominfo Kabupaten Subang. Petugas tidak meminta OTP, password, atau passphrase.</p>
</body>
</html>
