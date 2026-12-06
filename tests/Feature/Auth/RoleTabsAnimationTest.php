<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/** The reduced-motion media block of resources/css/app.css that mentions the given selector. */
function reducedMotionBlock(string $css, string $selector): string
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
| The sliding Pembeli/Penerbit tabs are a visual effect, verified in a real browser when they were built. These tests keep
| the pieces that make them work from being removed or changed by accident.
*/

it('marks the role tabs on the login and register pages for the sliding highlight', function (string $route) {
    $html = $this->get(route($route))->assertOk()->getContent();

    expect($html)->toContain('data-role-tabs')
        ->and($html)->toContain('id="tab-buyer"')
        ->and($html)->toContain('id="tab-publisher"');

    // the white highlight is the sliding indicator: the selected tab itself carries no background of its own
    preg_match('/<button[^>]*id="tab-buyer"[^>]*class="([^"]*)"/', $html, $m);
    expect($m[1] ?? '')->not->toContain('bg-white')->and($m[1] ?? '')->not->toContain('shadow-sm');
})->with(['login', 'register']);

it('defines the slide and entrance animations, and turns them off for reduced motion', function () {
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toContain('.role-tab-indicator')
        ->and($css)->toContain('@keyframes role-swap-in-right')
        ->and($css)->toContain('@keyframes role-swap-in-left')
        ->and($css)->toContain('[data-role-tabs]:not([data-role-tabs-ready])'); // plain highlight until the script runs

    // inside the reduced motion block both the indicator transition and the entrance animations are disabled
    $reduced = reducedMotionBlock($css, '.role-tab-indicator');
    expect($reduced)->toContain('.role-tab-indicator')->and($reduced)->toContain('.role-swap-left')->and($reduced)->toContain('animation: none');
});

it('keeps the helper respectful of reduced motion and of hidden elements', function () {
    $js = file_get_contents(base_path('resources/js/ikapi/shared/role-tabs.js'));

    expect($js)->toContain('prefers-reduced-motion')
        ->and($js)->toContain('offsetParent === null')
        ->and($js)->toContain('export function initRoleTabs')
        ->and($js)->toContain('export function playRoleSwap');
});

it('animates only when a person clicks a tab, never on page load', function (string $file, string $initialCall, string $clickCall) {
    $js = file_get_contents(base_path($file));

    expect($js)->toContain("import { initRoleTabs, playRoleSwap } from '../../shared/role-tabs.js'")
        ->and($js)->toContain($initialCall)
        ->and($js)->toContain($clickCall);

    // the initial setRole(...) call is made without the animate flag
    expect($initialCall)->not->toContain('animate');
})->with([
    'login' => ['resources/js/ikapi/p6/auth/login.js', "setRole(params.get('role') === 'publisher'", "setRole('publisher', true)"],
    'register' => ['resources/js/ikapi/p6/auth/register.js', "setRole(initial === 'publisher'", "setRole('publisher', { animate: true })"],
]);
