<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Verifies the Google sign-in setup without a browser:
 *   1. GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET are present and look right,
 *   2. Google accepts the credentials (a dummy authorization code is sent to the token endpoint:
 *      "invalid_grant" means the client is known and accepted, "invalid_client" means it is wrong),
 *   3. lists the redirect URIs that must be registered in Google Cloud Console.
 *
 *     php artisan google:check
 */
class GoogleCheckCommand extends Command
{
    protected $signature = 'google:check';

    protected $description = 'Check the Google sign-in configuration and the credentials against Google';

    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    public function handle(): int
    {
        $clientId = (string) config('services.google.client_id');
        $secret = (string) config('services.google.client_secret');
        $uris = $this->redirectUris();

        $this->newLine();
        $this->line('<options=bold>Login dengan Google - pemeriksaan pengaturan</>');
        $this->newLine();

        $problems = 0;

        if ($clientId === '') {
            $this->error('GOOGLE_CLIENT_ID belum diisi di .env');
            $problems++;
        } elseif (! str_ends_with($clientId, '.apps.googleusercontent.com')) {
            $this->warn('GOOGLE_CLIENT_ID tidak berakhiran ".apps.googleusercontent.com". Pastikan yang disalin adalah "Client ID", bukan nama project.');
            $problems++;
        } else {
            $this->info('GOOGLE_CLIENT_ID terisi ('.substr($clientId, 0, 8).'...'.substr($clientId, -28).')');
        }

        if ($secret === '') {
            $this->error('GOOGLE_CLIENT_SECRET belum diisi di .env');
            $problems++;
        } elseif (preg_match('/\s/', $secret) === 1) {
            $this->warn('GOOGLE_CLIENT_SECRET mengandung spasi. Salin ulang tanpa spasi di awal/akhir.');
            $problems++;
        } else {
            $this->info('GOOGLE_CLIENT_SECRET terisi ('.strlen($secret).' karakter)');
        }

        if ($problems === 0) {
            $problems += $this->verifyWithGoogle($clientId, $secret, $uris[0]);
        } else {
            $this->line('Pemeriksaan ke Google dilewati sampai kedua nilai terisi.');
        }

        $this->newLine();
        $this->line('<options=bold>Daftarkan di Google Cloud Console (Credentials > OAuth client > Authorized redirect URIs):</>');
        foreach ($uris as $uri) {
            $this->line('  '.$uri);
        }
        $this->line('Alamat harus persis sama (http/https, host, port, tanpa garis miring di akhir). Daftarkan semua alamat yang kamu pakai untuk membuka situs.');
        $this->newLine();
        $this->line('Jika layar persetujuan (OAuth consent screen) berstatus "Testing", tambahkan email Google yang akan mencoba login di "Test users".');
        $this->newLine();

        if ($problems === 0) {
            $this->info('Siap dipakai. Buka /masuk lalu tekan "Lanjutkan dengan Google".');

            return self::SUCCESS;
        }

        $this->error($problems.' masalah ditemukan. Perbaiki lalu jalankan ulang: php artisan google:check');

        return self::FAILURE;
    }

    /** Sends a dummy code: Google answers differently for unknown clients and for known clients with a bad code. */
    private function verifyWithGoogle(string $clientId, string $secret, string $redirectUri): int
    {
        try {
            $response = Http::asForm()->acceptJson()->timeout(10)->post(self::TOKEN_URL, [
                'code' => 'google-check-dummy-code',
                'client_id' => $clientId,
                'client_secret' => $secret,
                'redirect_uri' => $redirectUri,
                'grant_type' => 'authorization_code',
            ]);
        } catch (Throwable $e) {
            $this->warn('Tidak dapat menghubungi Google untuk memverifikasi kredensial ('.$e::class.'). Periksa koneksi internet lalu ulangi.');

            return 1;
        }

        $error = $response->json('error');

        return match ($error) {
            'invalid_grant' => $this->accept('Google menerima Client ID dan Client Secret.'),
            'invalid_client' => $this->reject('Google menolak kredensial (invalid_client). Client ID atau Client Secret salah, atau OAuth client sudah dihapus. Salin ulang dari Google Cloud Console.'),
            'unauthorized_client' => $this->reject('OAuth client ini tidak diizinkan memakai alur "authorization code" (unauthorized_client). Buat OAuth client bertipe "Web application".'),
            'redirect_uri_mismatch' => $this->reject('redirect_uri_mismatch. Daftarkan alamat callback di bawah pada OAuth client.'),
            default => $this->reject('Respons tidak terduga dari Google: '.(is_string($error) ? $error : 'HTTP '.$response->status()).' - '.mb_substr((string) $response->json('error_description'), 0, 160)),
        };
    }

    private function accept(string $message): int
    {
        $this->info($message);

        return 0;
    }

    private function reject(string $message): int
    {
        $this->error($message);

        return 1;
    }

    /**
     * Callback URIs to register: the configured one, otherwise APP_URL plus the common local spellings of it.
     *
     * @return list<string>
     */
    private function redirectUris(): array
    {
        $path = parse_url(route('login.google.callback'), PHP_URL_PATH) ?: '/masuk/google/callback';

        $configured = config('services.google.redirect');
        if (is_string($configured) && $configured !== '') {
            return [$configured];
        }

        $app = parse_url((string) config('app.url'));
        $scheme = $app['scheme'] ?? 'http';
        $port = isset($app['port']) ? ':'.$app['port'] : '';
        $host = $app['host'] ?? 'localhost';

        $uris = [$scheme.'://'.$host.$port.$path];

        if (in_array($host, ['localhost', '127.0.0.1'], true)) {
            $uris[] = 'http://localhost'.$port.$path;
            $uris[] = 'http://127.0.0.1'.$port.$path;
        }

        return array_values(array_unique($uris));
    }
}
