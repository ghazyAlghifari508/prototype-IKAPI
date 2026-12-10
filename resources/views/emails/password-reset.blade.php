<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Atur ulang kata sandi</title>
</head>
<body style="margin:0;padding:0;background:#f5f5f6;font-family:Arial,Helvetica,sans-serif;color:#222225;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5f5f6;padding:24px 12px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:16px;border:1px solid #e5e5e8;overflow:hidden;">
          <tr>
            <td style="background:#673de6;padding:24px 28px;color:#ffffff;">
              <p style="margin:0;font-size:13px;letter-spacing:.06em;text-transform:uppercase;opacity:.85;">IKAPI Jawa Barat</p>
              <h1 style="margin:6px 0 0;font-size:22px;line-height:1.3;">Atur ulang kata sandi</h1>
            </td>
          </tr>
          <tr>
            <td style="padding:28px;">
              <p style="margin:0 0 14px;font-size:15px;line-height:1.6;">Halo <strong>{{ $name }}</strong>,</p>
              <p style="margin:0 0 14px;font-size:15px;line-height:1.6;">
                Kami menerima permintaan untuk mengatur ulang kata sandi akun <strong>{{ $email }}</strong> di IKAPI Store Jawa Barat.
                Tekan tombol di bawah untuk membuat kata sandi baru.
              </p>

              <p style="margin:22px 0;">
                <a href="{{ $url }}" style="display:inline-block;background:#673de6;color:#ffffff;text-decoration:none;font-weight:bold;font-size:14px;padding:12px 22px;border-radius:10px;">Atur Ulang Kata Sandi</a>
              </p>

              <p style="margin:0 0 10px;font-size:13px;line-height:1.6;color:#6b6b73;">
                Tautan ini berlaku selama <strong>{{ $minutes }} menit</strong> dan hanya dapat digunakan satu kali.
              </p>
              <p style="margin:0 0 10px;font-size:13px;line-height:1.6;color:#6b6b73;">
                Jika kamu tidak meminta pengaturan ulang kata sandi, abaikan email ini. Kata sandimu tidak akan berubah dan akunmu tetap aman.
              </p>
              <p style="margin:16px 0 0;font-size:12px;line-height:1.6;color:#8a8a92;word-break:break-all;">
                Jika tombol tidak berfungsi, salin tautan berikut ke browser:<br>
                <a href="{{ $url }}" style="color:#673de6;">{{ $url }}</a>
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
