<?php

use App\Mail\AccountRegisteredMail;
use App\Models\IkapiMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

it('emails a buyer that the address is registered, with the password masked, right after registering', function () {
    Mail::fake();

    $this->post(route('register.store'), [
        'name' => 'Ahmad Hidayat',
        'email' => 'ahmad@example.test',
        'phone' => '081234567890',
        'password' => 'Sandi12345',
        'password_confirmation' => 'Sandi12345',
        'terms' => '1',
        '_form' => 'buyer',
    ])->assertRedirect(route('onboarding'));

    Mail::assertSent(AccountRegisteredMail::class, function (AccountRegisteredMail $mail) {
        $mail->assertSeeInHtml('ahmad@example.test', false);
        $mail->assertSeeInHtml('***', false);
        $mail->assertSeeInText('***');
        $mail->assertDontSeeInHtml('Sandi12345', false);
        $mail->assertDontSeeInText('Sandi12345');
        $mail->assertSeeInHtml('sudah terdaftar di web', false);

        return $mail->hasTo('ahmad@example.test') && $mail->accountType === 'Pembeli';
    });
    Mail::assertSentCount(1);
});

it('emails a publisher that the address is registered, with the password masked, after applying', function () {
    Mail::fake();
    IkapiMember::factory()->create(['member_number' => '042/JBA/2018']);

    $this->post(route('register.publisher.store'), [
        'publisher_name' => 'Penerbit Nusantara Jabar',
        'ikapi_member_number' => '042/JBA/2018',
        'address' => 'Jl. Cinambo No. 135, Cisaranten Wetan, Bandung 40294',
        'pic_name' => 'Asep Sunandar',
        'email' => 'redaksi@nusantara.test',
        'phone' => '022-7834112',
        'password' => 'Portal12345',
        'password_confirmation' => 'Portal12345',
        'terms' => '1',
        '_form' => 'publisher',
    ])->assertRedirect(route('publisher.status'));

    Mail::assertSent(AccountRegisteredMail::class, function (AccountRegisteredMail $mail) {
        $mail->assertSeeInHtml('redaksi@nusantara.test', false);
        $mail->assertSeeInHtml('***', false);
        $mail->assertDontSeeInHtml('Portal12345', false);
        $mail->assertDontSeeInText('Portal12345');
        $mail->assertSeeInHtml('menunggu verifikasi admin IKAPI', false);

        return $mail->hasTo('redaksi@nusantara.test') && $mail->accountType === 'Penerbit';
    });
});

it('does not send the email when the registration is rejected', function () {
    Mail::fake();
    User::factory()->create(['email' => 'ahmad@example.test']);

    $this->post(route('register.store'), [
        'name' => 'Ahmad Hidayat',
        'email' => 'ahmad@example.test',
        'phone' => '081234567890',
        'password' => 'Sandi12345',
        'password_confirmation' => 'Sandi12345',
        'terms' => '1',
        '_form' => 'buyer',
    ])->assertSessionHasErrors('email');

    Mail::assertNothingSent();
});

it('still completes the registration when the mail server is unreachable', function () {
    config([
        'mail.default' => 'smtp',
        'mail.mailers.smtp.host' => '127.0.0.1',
        'mail.mailers.smtp.port' => 1,
    ]);

    $this->post(route('register.store'), [
        'name' => 'Ahmad Hidayat',
        'email' => 'ahmad@example.test',
        'phone' => '081234567890',
        'password' => 'Sandi12345',
        'password_confirmation' => 'Sandi12345',
        'terms' => '1',
        '_form' => 'buyer',
    ])->assertRedirect(route('onboarding'));

    $this->assertDatabaseHas('users', ['email' => 'ahmad@example.test']);
});

it('renders the google variant without a password line', function () {
    $user = User::factory()->make(['name' => 'Siti', 'email' => 'siti@example.test']);

    $mail = new AccountRegisteredMail($user, false, 'Pembeli', 'http://localhost/masuk');

    $mail->assertSeeInHtml('siti@example.test', false);
    $mail->assertSeeInHtml('Akun Google', false);
    $mail->assertDontSeeInHtml('Kata sandi:', false);
});

it('never carries the password inside the mailable, only a flag', function () {
    $reflection = new ReflectionClass(AccountRegisteredMail::class);
    $names = array_map(fn (ReflectionProperty $p) => $p->getName(), $reflection->getProperties());

    expect($names)->not->toContain('password')->and($names)->toContain('hasPassword');

    $mail = new AccountRegisteredMail(User::factory()->make(['email' => 'a@example.test']), true, 'Pembeli', 'http://localhost/masuk');

    $mail->assertSeeInHtml('Kata sandi:', false);
    $mail->assertSeeInHtml('***', false);
    $mail->assertSeeInHtml('tidak ditampilkan di email ini', false);
});
