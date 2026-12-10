<?php

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

const GC_CLIENT_ID = '123456789012-abcdefghijklmnopqrstuvwxyz012345.apps.googleusercontent.com';
const GC_SECRET = 'GOCSPX-SuperSecretValue-1234567890';

beforeEach(function () {
    config([
        'services.google.client_id' => GC_CLIENT_ID,
        'services.google.client_secret' => GC_SECRET,
        'services.google.redirect' => null,
        'app.url' => 'http://localhost:8000',
    ]);
});

it('reports missing credentials, skips Google and still lists the redirect URIs', function () {
    config(['services.google.client_id' => null, 'services.google.client_secret' => null]);
    Http::fake();

    $this->artisan('google:check')
        ->expectsOutputToContain('GOOGLE_CLIENT_ID belum diisi')
        ->expectsOutputToContain('GOOGLE_CLIENT_SECRET belum diisi')
        ->expectsOutputToContain('http://localhost:8000/masuk/google/callback')
        ->expectsOutputToContain('http://127.0.0.1:8000/masuk/google/callback')
        ->assertExitCode(1);

    Http::assertNothingSent();
});

it('accepts credentials that Google knows (invalid_grant for the dummy code)', function () {
    Http::fake(['oauth2.googleapis.com/token' => Http::response(['error' => 'invalid_grant', 'error_description' => 'Malformed auth code.'], 400)]);

    $this->artisan('google:check')
        ->expectsOutputToContain('Google menerima Client ID dan Client Secret.')
        ->expectsOutputToContain('Siap dipakai')
        ->assertExitCode(0);

    Http::assertSent(fn ($request) => $request->url() === 'https://oauth2.googleapis.com/token'
        && $request['client_id'] === GC_CLIENT_ID
        && $request['client_secret'] === GC_SECRET
        && $request['redirect_uri'] === 'http://localhost:8000/masuk/google/callback'
        && $request['grant_type'] === 'authorization_code');
});

it('rejects credentials that Google does not accept', function () {
    Http::fake(['oauth2.googleapis.com/token' => Http::response(['error' => 'invalid_client', 'error_description' => 'The OAuth client was not found.'], 401)]);

    $this->artisan('google:check')
        ->expectsOutputToContain('Google menolak kredensial (invalid_client)')
        ->expectsOutputToContain('1 masalah ditemukan')
        ->assertExitCode(1);
});

it('explains a client that is not a web application', function () {
    Http::fake(['oauth2.googleapis.com/token' => Http::response(['error' => 'unauthorized_client'], 400)]);

    $this->artisan('google:check')->expectsOutputToContain('bertipe "Web application"')->assertExitCode(1);
});

it('handles an unreachable Google without crashing', function () {
    Http::fake(fn () => throw new ConnectionException('timeout'));

    $this->artisan('google:check')
        ->expectsOutputToContain('Tidak dapat menghubungi Google')
        ->assertExitCode(1);
});

it('flags a client id that does not look like one, without calling Google', function () {
    config(['services.google.client_id' => 'ikapi-jabar']);
    Http::fake();

    $this->artisan('google:check')
        ->expectsOutputToContain('tidak berakhiran ".apps.googleusercontent.com"')
        ->assertExitCode(1);

    Http::assertNothingSent();
});

it('flags whitespace pasted into the secret', function () {
    config(['services.google.client_secret' => 'GOCSPX-abc def']);
    Http::fake();

    $this->artisan('google:check')->expectsOutputToContain('mengandung spasi')->assertExitCode(1);
});

it('shows only the configured redirect URI when one is fixed', function () {
    config(['services.google.redirect' => 'https://toko.example.test/masuk/google/callback']);
    Http::fake(['oauth2.googleapis.com/token' => Http::response(['error' => 'invalid_grant'], 400)]);

    $this->artisan('google:check')
        ->expectsOutputToContain('https://toko.example.test/masuk/google/callback')
        ->doesntExpectOutputToContain('127.0.0.1')
        ->assertExitCode(0);
});

it('never prints the client secret', function () {
    Http::fake(['oauth2.googleapis.com/token' => Http::response(['error' => 'invalid_grant'], 400)]);

    $this->artisan('google:check')->doesntExpectOutputToContain('SuperSecretValue')->assertExitCode(0);
});
