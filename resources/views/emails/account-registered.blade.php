<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pendaftaran berhasil</title>
</head>
<body style="margin:0;padding:0;background:#f5f5f6;font-family:Arial,Helvetica,sans-serif;color:#222225;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5f5f6;padding:24px 12px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:16px;border:1px solid #e5e5e8;overflow:hidden;">
          <tr>
            <td style="background:#673de6;padding:24px 28px;color:#ffffff;">
              <p style="margin:0;font-size:13px;letter-spacing:.06em;text-transform:uppercase;opacity:.85;">IKAPI Jawa Barat</p>
              <h1 style="margin:6px 0 0;font-size:22px;line-height:1.3;">Pendaftaran berhasil</h1>
            </td>
          </tr>
          <tr>
            <td style="padding:28px;">
              <p style="margin:0 0 14px;font-size:15px;line-height:1.6;">Halo <strong>{{ $user->name }}</strong>,</p>

              @if ($accountType === 'Penerbit')
                <p style="margin:0 0 14px;font-size:15px;line-height:1.6;">
                  Terima kasih sudah mendaftar{{ $publisherName ? ' sebagai penerbit '.$publisherName : ' sebagai penerbit' }}.
                  Email <strong>{{ $user->email }}</strong> kini sudah terdaftar di web <strong>IKAPI Store Jawa Barat</strong>.
                  Pengajuanmu sedang menunggu verifikasi admin IKAPI. Dashboard penerbit dapat digunakan setelah pengajuan disetujui.
                </p>
              @else
                <p style="margin:0 0 14px;font-size:15px;line-height:1.6;">
                  Selamat datang! Email <strong>{{ $user->email }}</strong> kini sudah terdaftar di web
                  <strong>IKAPI Store Jawa Barat</strong>. Kamu bisa langsung menjelajahi katalog buku dan membaca koleksimu.
                </p>
              @endif

              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:18px 0;background:#f5f5f6;border-radius:12px;border:1px solid #e5e5e8;">
                <tr>
                  <td style="padding:16px 18px;font-size:14px;line-height:1.7;">
                    <p style="margin:0 0 8px;font-size:12px;font-weight:bold;letter-spacing:.06em;text-transform:uppercase;color:#6b6b73;">Data akunmu</p>
                    <p style="margin:0;"><span style="color:#6b6b73;">Jenis akun:</span> <strong>{{ $accountType }}</strong></p>
                    <p style="margin:0;"><span style="color:#6b6b73;">Email:</span> <strong>{{ $user->email }}</strong></p>
                    @if ($hasPassword)
                      <p style="margin:0;"><span style="color:#6b6b73;">Kata sandi:</span> <strong style="font-family:Consolas,Menlo,monospace;letter-spacing:.08em;">***</strong></p>
                    @else
                      <p style="margin:0;"><span style="color:#6b6b73;">Metode masuk:</span> <strong>Akun Google</strong> (tanpa kata sandi)</p>
                    @endif
                  </td>
                </tr>
              </table>

              <p style="margin:0 0 20px;">
                <a href="{{ $loginUrl }}" style="display:inline-block;background:#673de6;color:#ffffff;text-decoration:none;font-weight:bold;font-size:14px;padding:12px 22px;border-radius:10px;">Masuk ke Akun</a>
              </p>

              @if ($hasPassword)
                <p style="margin:0 0 10px;font-size:13px;line-height:1.6;color:#6b6b73;">
                  Demi keamanan, kata sandimu tidak ditampilkan di email ini. Gunakan kata sandi yang kamu buat saat mendaftar, dan jangan bagikan ke siapa pun. Jika lupa, gunakan fitur "Lupa kata sandi" di halaman masuk.
                </p>
              @endif
              <p style="margin:0;font-size:13px;line-height:1.6;color:#6b6b73;">
                Jika kamu tidak merasa mendaftar di IKAPI Store Jawa Barat, abaikan email ini atau hubungi admin IKAPI.
              </p>
            </td>
          </tr>
          <tr>
            <td style="padding:16px 28px;background:#fafafa;border-top:1px solid #e5e5e8;font-size:12px;color:#8a8a92;">
              Email otomatis dari IKAPI Store Jawa Barat. Mohon tidak membalas email ini.
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
