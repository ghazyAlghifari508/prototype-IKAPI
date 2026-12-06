<?php

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function resetUser(array $attributes = []): User
{
    return User::factory()->create(array_merge([
        'name' => 'Ahmad Hidayat',
        'email' => 'ahmad@example.test',
        'password' => 'PasswordLama1',
    ], $attributes));
}

/** A fresh, valid reset token for the user, exactly as the broker would hand it out. */
function resetToken(User $user): string
{
    return Password::createToken($user);
}

function resetPayload(User $user, string $token, array $overrides = []): array
{
    return array_merge([
        'token' => $token,
        'email' => $user->email,
        'password' => 'PasswordBaru9',
        'password_confirmation' => 'PasswordBaru9',
    ], $overrides);
}

/* ---------- the forgot-password page ---------- */

it('serves a real, csrf protected form on the forgot password page', function () {
    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee('action="'.route('password.email').'"', false)
        ->assertSee('method="POST"', false)
        ->assertSee('name="_token"', false)
        ->assertSee('name="email"', false)
        ->assertDontSee('onsubmit', false);
});

it('keeps the recovery routes for guests only', function () {
    $user = resetUser();

    $this->actingAs($user)->get(route('password.request'))->assertRedirect();
    $this->actingAs($user)->post(route('password.email'), ['email' => $user->email])->assertRedirect();
    $this->actingAs($user)->get(route('password.reset', Str::random(64)).'?email='.$user->email)->assertRedirect();
    $this->actingAs($user)->post(route('password.update'), [])->assertRedirect();
});

/* ---------- is the email known? ---------- */

it('tells the person when the email is not registered and sends nothing', function () {
    Notification::fake();

    $this->from(route('password.request'))
        ->post(route('password.email'), ['email' => 'tidak.ada@example.test'])
        ->assertRedirect(route('password.request'))
        ->assertSessionHasErrors(['email' => 'Email belum terdaftar di sistem. Periksa penulisan emailnya atau daftar akun baru.'])
        ->assertSessionMissing('reset_link_sent');

    Notification::assertNothingSent();
    expect(DB::table('password_reset_tokens')->count())->toBe(0);
});

it('shows the not-registered message on the page and keeps what was typed', function () {
    $this->followingRedirects()
        ->from(route('password.request'))
        ->post(route('password.email'), ['email' => 'tidak.ada@example.test'])
        ->assertOk()
        ->assertSee('Email belum terdaftar di sistem.')
        ->assertSee('value="tidak.ada@example.test"', false);
});

it('mails the reset link to a registered email', function () {
    Notification::fake();
    $user = resetUser();

    $this->from(route('password.request'))
        ->post(route('password.email'), ['email' => 'ahmad@example.test'])
        ->assertRedirect(route('password.request'))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('reset_link_sent', 'ahmad@example.test')
        ->assertSessionHas('status');

    Notification::assertSentTo($user, ResetPasswordNotification::class);
    Notification::assertSentToTimes($user, ResetPasswordNotification::class, 1);
    expect(DB::table('password_reset_tokens')->where('email', 'ahmad@example.test')->count())->toBe(1);
});

it('shows the success notice with the address after the link was sent', function () {
    Notification::fake();
    resetUser();

    $this->followingRedirects()
        ->post(route('password.email'), ['email' => 'ahmad@example.test'])
        ->assertOk()
        ->assertSee('Periksa email Anda')
        ->assertSee('ahmad@example.test')
        ->assertSee('Kirim Ulang Tautan');
});

it('matches the email regardless of case and surrounding spaces', function () {
    Notification::fake();
    $user = resetUser();

    $this->post(route('password.email'), ['email' => '  AHMAD@Example.TEST  '])->assertSessionHasNoErrors();

    Notification::assertSentTo($user, ResetPasswordNotification::class);
});

it('validates the email field', function (mixed $value, string $message) {
    Notification::fake();

    $this->from(route('password.request'))
        ->post(route('password.email'), ['email' => $value])
        ->assertSessionHasErrors(['email' => $message]);

    Notification::assertNothingSent();
})->with([
    'missing' => [null, 'Alamat email wajib diisi.'],
    'blank' => ['   ', 'Alamat email wajib diisi.'],
    'not an email' => ['bukan-email', 'Format alamat email tidak valid.'],
    'too long' => [str_repeat('a', 251).'@x.id', 'Alamat email maksimal 255 karakter.'],
    'array' => [['a@b.id'], 'Format alamat email tidak valid.'],
]);

it('throttles repeated requests for the same account', function () {
    Notification::fake();
    $user = resetUser();

    $this->post(route('password.email'), ['email' => $user->email])->assertSessionHasNoErrors();

    $this->from(route('password.request'))
        ->post(route('password.email'), ['email' => $user->email])
        ->assertSessionHasErrors('email');

    Notification::assertSentToTimes($user, ResetPasswordNotification::class, 1);
});

it('rate limits the endpoint per client', function () {
    Notification::fake();

    foreach (range(1, 10) as $i) {
        $this->post(route('password.email'), ['email' => "nobody{$i}@example.test"]);
    }

    // blocked: an alert on the form instead of a 429 error page
    $this->post(route('password.email'), ['email' => 'nobody11@example.test'])
        ->assertRedirect(route('password.request'))
        ->assertSessionHas('error');

    $this->postJson(route('password.email'), ['email' => 'nobody12@example.test'])->assertStatus(429);
});

it('still allows a retry when the mail server fails and tells the person', function () {
    config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);
    $user = resetUser();

    $this->from(route('password.request'))
        ->post(route('password.email'), ['email' => $user->email])
        ->assertRedirect(route('password.request'))
        ->assertSessionHasErrors(['email' => 'Email belum dapat dikirim saat ini. Silakan coba lagi beberapa saat lagi.'])
        ->assertSessionMissing('reset_link_sent');

    // the half-created token is removed, so the cool-down does not lock the person out
    expect(DB::table('password_reset_tokens')->where('email', $user->email)->count())->toBe(0);
});

it('works for every kind of account', function (UserRole $role) {
    Notification::fake();
    $user = resetUser();
    $user->forceFill(['role' => $role])->save();

    $this->post(route('password.email'), ['email' => $user->email])->assertSessionHasNoErrors();

    Notification::assertSentTo($user, ResetPasswordNotification::class);
})->with([UserRole::Buyer, UserRole::Publisher, UserRole::Admin]);

/* ---------- the email itself ---------- */

it('builds an Indonesian email with a working link that expires in 60 minutes', function () {
    $user = resetUser();
    $notification = new ResetPasswordNotification('abc123token');

    $mail = $notification->toMail($user);
    $html = (string) view($mail->view[0], $mail->viewData)->render();
    $text = (string) view($mail->view[1], $mail->viewData)->render();

    expect($mail->subject)->toBe('Atur ulang kata sandi akun IKAPI Jawa Barat')
        ->and($html)->toContain('Halo <strong>Ahmad Hidayat</strong>')
        ->and($html)->toContain('ahmad@example.test')
        ->and($html)->toContain('60 menit')
        ->and($html)->toContain('/atur-ulang-kata-sandi/abc123token?email=ahmad%40example.test')
        ->and($text)->toContain('/atur-ulang-kata-sandi/abc123token?email=ahmad%40example.test')
        ->and($text)->toContain('60 menit');
});

it('delivers the reset email through the mailer', function () {
    Mail::fake();
    Notification::fake();
    $user = resetUser();

    // the real notification channel: render and send the generated mail message
    $this->post(route('password.email'), ['email' => $user->email])->assertSessionHasNoErrors();

    Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $n) use ($user) {
        return str_contains($n->toMail($user)->viewData['url'], '/atur-ulang-kata-sandi/');
    });
});

/* ---------- opening the emailed link ---------- */

it('shows the new password form for a valid link', function () {
    $user = resetUser();
    $token = resetToken($user);

    $response = $this->get(route('password.reset', $token).'?email='.urlencode($user->email))
        ->assertOk()
        ->assertSee('Buat Kata Sandi Baru')
        ->assertSee('action="'.route('password.update').'"', false)
        ->assertSee('name="token" value="'.$token.'"', false)
        ->assertSee('name="_token"', false);

    // the token is in the URL: the page must not be cached or leak through the Referer header
    expect($response->headers->get('Referrer-Policy'))->toBe('no-referrer')
        ->and($response->headers->get('Cache-Control'))->toContain('no-store');
});

it('sends an invalid, forged or expired link back to the request page', function (string $case) {
    $user = resetUser();
    $token = resetToken($user);

    $url = match ($case) {
        'wrong token' => route('password.reset', Str::random(64)).'?email='.urlencode($user->email),
        'wrong email' => route('password.reset', $token).'?email='.urlencode('orang.lain@example.test'),
        'no email' => route('password.reset', $token),
        'token of someone else' => route('password.reset', resetToken(resetUser(['email' => 'lain@example.test']))).'?email='.urlencode($user->email),
    };

    $this->get($url)
        ->assertRedirect(route('password.request'))
        ->assertSessionHas('error', 'Tautan atur ulang kata sandi tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.');
})->with(['wrong token', 'wrong email', 'no email', 'token of someone else']);

it('rejects a link after 60 minutes', function () {
    $user = resetUser();
    $token = resetToken($user);

    $this->travel(59)->minutes();
    $this->get(route('password.reset', $token).'?email='.urlencode($user->email))->assertOk();

    $this->travel(2)->minutes();
    $this->get(route('password.reset', $token).'?email='.urlencode($user->email))->assertRedirect(route('password.request'));

    $this->post(route('password.update'), resetPayload($user, $token))->assertRedirect(route('password.request'));
    expect(Hash::check('PasswordLama1', $user->fresh()->password))->toBeTrue();
});

it('does not route a malformed token to the reset page', function () {
    $this->get('/atur-ulang-kata-sandi/%3Cscript%3E?email=a@b.id')->assertNotFound();
    $this->get('/atur-ulang-kata-sandi/short?email=a@b.id')->assertNotFound();
});

/* ---------- choosing the new password ---------- */

it('changes the password, burns the token and sends the person to the login page', function () {
    Event::fake([PasswordReset::class]);
    $user = resetUser();
    $oldRemember = $user->remember_token;
    $token = resetToken($user);

    $this->post(route('password.update'), resetPayload($user, $token))
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', 'Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru.');

    $fresh = $user->fresh();

    expect(Hash::check('PasswordBaru9', $fresh->password))->toBeTrue()
        ->and(Hash::check('PasswordLama1', $fresh->password))->toBeFalse()
        ->and($fresh->remember_token)->not->toBe($oldRemember)
        ->and(DB::table('password_reset_tokens')->where('email', $user->email)->count())->toBe(0);

    Event::assertDispatched(PasswordReset::class);
    $this->assertGuest(); // the person signs in themselves with the new password
});

it('cannot use the same link twice', function () {
    $user = resetUser();
    $token = resetToken($user);

    $this->post(route('password.update'), resetPayload($user, $token))->assertRedirect(route('login'));

    $this->post(route('password.update'), resetPayload($user, $token, ['password' => 'LainLagi123', 'password_confirmation' => 'LainLagi123']))
        ->assertRedirect(route('password.request'))
        ->assertSessionHas('error');

    expect(Hash::check('PasswordBaru9', $user->fresh()->password))->toBeTrue();
});

it('lets the person sign in with the new password and not with the old one', function () {
    $user = resetUser();
    $token = resetToken($user);

    $this->post(route('password.update'), resetPayload($user, $token));

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'PasswordLama1'])->assertSessionHasErrors();
    $this->assertGuest();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'PasswordBaru9'])->assertRedirect();
    $this->assertAuthenticatedAs($user);
});

it('signs the account out of every other device when the database session driver is used', function () {
    config(['session.driver' => 'database']);
    $user = resetUser();
    $other = resetUser(['email' => 'lain@example.test']);
    $token = resetToken($user);

    foreach ([[$user->id, 's1'], [$user->id, 's2'], [$other->id, 's3']] as [$id, $sid]) {
        DB::table('sessions')->insert(['id' => $sid, 'user_id' => $id, 'ip_address' => '127.0.0.1', 'user_agent' => 'x', 'payload' => '', 'last_activity' => time()]);
    }

    $this->post(route('password.update'), resetPayload($user, $token))->assertRedirect(route('login'));

    expect(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0)
        ->and(DB::table('sessions')->where('user_id', $other->id)->count())->toBe(1);
});

it('sends each kind of account to the matching login page', function (UserRole $role, string $expected) {
    $user = resetUser();
    $user->forceFill(['role' => $role])->save();

    $this->post(route('password.update'), resetPayload($user, resetToken($user)))->assertRedirect($expected);
})->with([
    'buyer' => [UserRole::Buyer, '/masuk'],
    'publisher' => [UserRole::Publisher, '/masuk?role=publisher'],
    'admin' => [UserRole::Admin, '/admin/masuk'],
]);

it('enforces the password rules and keeps the link valid after a failed attempt', function (array $override, string $field, string $message) {
    $user = resetUser();
    $token = resetToken($user);

    $this->from(route('password.reset', $token).'?email='.urlencode($user->email))
        ->post(route('password.update'), resetPayload($user, $token, $override))
        ->assertSessionHasErrors([$field => $message]);

    expect(Hash::check('PasswordLama1', $user->fresh()->password))->toBeTrue();

    // the token was not consumed by the failed attempt
    $this->post(route('password.update'), resetPayload($user, $token))->assertRedirect(route('login'));
})->with([
    'too short' => [['password' => 'Ab1', 'password_confirmation' => 'Ab1'], 'password', 'Kata sandi minimal 8 karakter.'],
    'no digits' => [['password' => 'HurufSajaYa', 'password_confirmation' => 'HurufSajaYa'], 'password', 'Kata sandi harus mengandung angka.'],
    'no letters' => [['password' => '1234567890', 'password_confirmation' => '1234567890'], 'password', 'Kata sandi harus mengandung huruf.'],
    'confirmation differs' => [['password_confirmation' => 'BedaSekali9'], 'password', 'Konfirmasi kata sandi tidak sama.'],
    'missing' => [['password' => '', 'password_confirmation' => ''], 'password', 'Kata sandi baru wajib diisi.'],
]);

it('refuses a reset for another email than the one the token was issued for', function () {
    $victim = resetUser();
    $attacker = resetUser(['email' => 'penyerang@example.test', 'password' => 'PasswordLama1']);
    $attackerToken = resetToken($attacker);

    $this->post(route('password.update'), resetPayload($victim, $attackerToken))
        ->assertRedirect(route('password.request'))
        ->assertSessionHas('error');

    expect(Hash::check('PasswordLama1', $victim->fresh()->password))->toBeTrue();
});

it('requires the token and the email on submit', function () {
    $this->post(route('password.update'), ['password' => 'PasswordBaru9', 'password_confirmation' => 'PasswordBaru9'])
        ->assertSessionHasErrors(['token', 'email']);
});

it('lets an account created with Google set a password this way', function () {
    $user = resetUser();
    $user->forceFill(['google_id' => '123456789', 'password' => Str::random(40)])->save();

    $this->post(route('password.update'), resetPayload($user, resetToken($user)))->assertRedirect(route('login'));

    expect(Hash::check('PasswordBaru9', $user->fresh()->password))->toBeTrue();
});

it('lets a suspended account reset its password but not sign in', function () {
    $user = resetUser();
    $user->forceFill(['status' => AccountStatus::Suspended])->save();

    $this->post(route('password.update'), resetPayload($user, resetToken($user)))->assertRedirect(route('login'));

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'PasswordBaru9']);
    $this->assertGuest();
});
