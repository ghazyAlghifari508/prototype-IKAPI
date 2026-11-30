<?php

use App\Support\Frontend\DemoPreview;

it('enables the demo preview by default only outside production', function () {
    expect(config('frontend-transition.demo_preview'))->toBeTrue()
        ->and(DemoPreview::enabled())->toBeTrue();
});

it('renders the server flag and the demo chatbot only while the preview is enabled', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('"demoPreview":true', false)
        ->assertSee('chatbot-widget', false);
});

it('disables every demo module when the server flag is off', function () {
    config(['frontend-transition.demo_preview' => false]);

    expect(DemoPreview::enabled())->toBeFalse();

    $this->get('/')
        ->assertOk()
        ->assertSee('"demoPreview":false', false)
        ->assertDontSee('chatbot-widget', false);
});

it('hard-disables the preview in production even when the env flag is true', function () {
    config(['frontend-transition.demo_preview' => true]);
    $this->app->detectEnvironment(fn () => 'production');

    expect(DemoPreview::enabled())->toBeFalse();

    $this->get('/')
        ->assertOk()
        ->assertSee('"demoPreview":false', false);
});

it('never exposes sensitive authentication fields in the client context', function () {
    $response = $this->get('/');
    $html = $response->getContent();

    preg_match('/<script type="application\/json" id="ikapi-identity-context">(.*?)<\/script>/s', $html, $m);

    expect($m)->not->toBeEmpty();

    $context = json_decode($m[1], true);

    expect($context)->toHaveKeys(['authenticated', 'role', 'name', 'initials', 'email', 'portal'])
        ->and($context)->not->toHaveKey('password')
        ->and($context)->not->toHaveKey('remember_token')
        ->and($context)->not->toHaveKey('id');
});
