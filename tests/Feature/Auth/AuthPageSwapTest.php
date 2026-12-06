<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/** The reduced-motion media block of resources/css/app.css that mentions the given selector. */
function reducedMotionBlockFor(string $css, string $selector): string
{
    preg_match_all('/@media \(prefers-reduced-motion: reduce\) \{.*?\n\}/s', $css, $m);

    foreach ($m[0] as $block) {
        if (str_contains($block, $selector)) {
            return $block;
        }
    }

    return '';
}

/*
| Moving between the auth pages slides the form panel out and the next page's panel in. It is a visual effect that was
| verified in a real browser when it was built; these tests keep its pieces from being removed by accident.
*/

it('marks the form panel on every auth page and keeps the illustration out of the animation', function (string $route) {
    $html = $this->get(route($route))->assertOk()->getContent();

    expect(substr_count($html, 'data-auth-panel'))->toBe(1);
    // the marker is on the form column, after the illustration panel
    expect(strpos($html, 'data-auth-panel'))->toBeGreaterThan(strpos($html, 'auth_register_reading.png'));
})->with(['login', 'register', 'password.request']);

it('tells each auth link which way the page is heading', function () {
    $login = $this->get(route('login'))->getContent();
    $register = $this->get(route('register'))->getContent();
    $forgot = $this->get(route('password.request'))->getContent();

    expect($login)->toMatch('/id="switch-link" data-auth-swap="forward"/')   // Masuk -> Daftar
        ->and($login)->toMatch('/id="forgot-link" data-auth-swap="forward"/')   // Masuk -> Lupa kata sandi
        ->and($register)->toMatch('/id="switch-link" data-auth-swap="back"/')   // Daftar -> Masuk
        ->and($forgot)->toMatch('/id="back-to-login"[^>]*data-auth-swap="back"/')
        ->and($forgot)->toMatch('/href="[^"]*daftar"[^>]*data-auth-swap="forward"/');
});

it('keeps the links real: they still point at the actual pages without JavaScript', function () {
    $this->get(route('login'))->assertSee('href="'.route('register').'"', false);
    $this->get(route('register'))->assertSee('href="'.route('login').'"', false);
});

it('defines the slide out and slide in animations, and turns them off for reduced motion', function () {
    $css = file_get_contents(base_path('resources/css/app.css'));

    foreach (['@keyframes auth-leave-to-left', '@keyframes auth-leave-to-right', '@keyframes auth-enter-from-right', '@keyframes auth-enter-from-left', '.auth-leave-forward', '.auth-leave-back', '.auth-enter-forward', '.auth-enter-back'] as $needle) {
        expect($css)->toContain($needle);
    }

    $reduced = reducedMotionBlockFor($css, '.auth-leave-forward');
    expect($reduced)->toContain('.auth-leave-forward')->and($reduced)->toContain('.auth-enter-back')->and($reduced)->toContain('animation: none');
});

it('only intercepts plain same-site clicks and never leaves a page half faded', function () {
    $js = file_get_contents(base_path('resources/js/ikapi/shared/auth-swap.js'));

    expect($js)->toContain('prefers-reduced-motion')                        // immediate navigation for reduced motion
        ->and($js)->toContain('event.metaKey || event.ctrlKey || event.shiftKey || event.altKey')  // new tab / window
        ->and($js)->toContain('event.button !== 0')                              // middle / right click
        ->and($js)->toContain("link.target !== '_self'")                         // target=_blank
        ->and($js)->toContain('url.origin !== window.location.origin')           // external links
        ->and($js)->toContain('event.persisted')                                 // back/forward cache
        ->and($js)->toContain('window.setTimeout')                               // navigation never depends on animationend
        ->and($js)->toContain('HINT_TTL_MS');                                    // a stale hint never replays an entrance
});

it('loads the page swap script on every page, outside the demo preview', function () {
    $entry = file_get_contents(base_path('resources/js/app.js'));
    $demoStart = strpos($entry, 'async function bootDemoPreview');

    expect(substr($entry, 0, $demoStart))->toContain("./ikapi/shared/auth-swap.js")
        ->and(substr($entry, $demoStart))->not->toContain('auth-swap.js');
});
