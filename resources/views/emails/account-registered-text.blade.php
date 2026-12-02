Halo {{ $user->name }},

@if ($accountType === 'Penerbit')
Terima kasih sudah mendaftar sebagai penerbit{{ $publisherName ? ' '.$publisherName : '' }}. Email {{ $user->email }} kini sudah terdaftar di web IKAPI Store Jawa Barat.
Pengajuanmu sedang menunggu verifikasi admin IKAPI. Dashboard penerbit dapat digunakan setelah disetujui.
@else
Selamat datang! Email {{ $user->email }} kini sudah terdaftar di web IKAPI Store Jawa Barat.
@endif

DATA AKUNMU
Jenis akun : {{ $accountType }}
Email      : {{ $user->email }}
@if ($hasPassword)
Kata sandi : ***
@else
Metode masuk: Akun Google (tanpa kata sandi)
@endif

Masuk ke akun: {{ $loginUrl }}

@if ($hasPassword)
Demi keamanan, kata sandimu tidak ditampilkan di email ini. Gunakan kata sandi yang kamu buat saat mendaftar dan jangan bagikan ke siapa pun. Jika lupa, gunakan fitur "Lupa kata sandi" di halaman masuk.
@endif
Jika kamu tidak merasa mendaftar, abaikan email ini atau hubungi admin IKAPI.

IKAPI Store Jawa Barat
