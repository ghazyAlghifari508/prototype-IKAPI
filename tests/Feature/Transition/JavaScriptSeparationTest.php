<?php

/**
 * Static integration checks for the B9 JavaScript module boundary.
 *
 * There is no JavaScript test runner in this repository and B9 must not add one only for this phase.
 * These checks verify the import graph and the documented cross-module contract; the Vite build is
 * the runtime-level syntax/module verification (see the validation report).
 */
function jsPath(string $relative): string
{
    return base_path('resources/js/'.$relative);
}

it('has the extracted cart, checkout, payment and shared modules', function () {
    foreach ([
        'ikapi/cart/cart.js',
        'ikapi/checkout/checkout.js',
        'ikapi/checkout/payment.js',
        'ikapi/shared/http.js',
        'ikapi/shared/form-errors.js',
        'ikapi/shared/notifications.js',
        'ikapi/shared/session-context.js',
    ] as $file) {
        expect(is_file(jsPath($file)))->toBeTrue("Missing module: {$file}");
    }

    expect(is_file(jsPath('ikapi/p6/checkout/cart.js')))->toBeFalse();
});

it('resolves every relative import in the Vite entry', function () {
    $app = (string) file_get_contents(jsPath('app.js'));

    preg_match_all('/(?:import\s+[\'"]|import\(\s*[\'"])\.\/([^\'"]+)[\'"]/', $app, $matches);

    expect($matches[1])->not->toBeEmpty();

    foreach (array_unique($matches[1]) as $relative) {
        expect(is_file(base_path('resources/js/'.$relative)))->toBeTrue("Unresolved import: {$relative}");
    }

    expect($app)->not->toContain('p6/checkout/cart.js');
});

it('documents the cart to checkout handoff in both modules', function () {
    $cart = (string) file_get_contents(jsPath('ikapi/cart/cart.js'));
    $checkout = (string) file_get_contents(jsPath('ikapi/checkout/checkout.js'));
    $payment = (string) file_get_contents(jsPath('ikapi/checkout/payment.js'));

    expect($cart)->toContain('ikapi:cart:checkout-requested')
        ->and($checkout)->toContain('ikapi:cart:checkout-requested')
        ->and($checkout)->toContain('window.IkapiCheckoutPayment')
        ->and($payment)->toContain('window.IkapiCheckoutPayment');

    // No simulation gate may come back: the payment module only drives the real gateway flow.
    expect($payment)->not->toContain('demoPreviewEnabled')
        ->and($payment)->not->toContain('paymentPrototypeEnabled')
        ->and($payment)->not->toContain('qaToolsEnabled');
});

it('keeps the shared HTTP utility free of domain business rules', function () {
    $http = (string) file_get_contents(jsPath('ikapi/shared/http.js'));

    // Strip comments: the header explains which semantics do NOT belong here.
    $code = preg_replace('/\/\*[\s\S]*?\*\//', '', $http);
    $code = preg_replace('/^\s*\/\/.*$/m', '', (string) $code);

    foreach (['midtrans', 'entitlement', 'withdrawal', 'commission', 'cart_items', 'payment.store'] as $term) {
        expect(strtolower((string) $code))->not->toContain($term);
    }
});
