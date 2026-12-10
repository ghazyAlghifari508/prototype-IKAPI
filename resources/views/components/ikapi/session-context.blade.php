{{--
  Minimal client-side context for shared JavaScript.

  Contains presentation-only identity + the server-controlled demo preview flag. It is NOT an
  authorization channel: every protected request is re-checked by B7 middleware/policies. No password,
  token, session id, key, bank, payment or financial field is exposed.
--}}
@php
    $viewer = \App\Support\Presentation\ViewerIdentity::current();
    $runtime = [
        'demoPreview' => \App\Support\Frontend\DemoPreview::enabled(),
        'paymentPrototype' => \App\Support\Payments\PrototypePaymentMode::enabled(),
        'qaTools' => (bool) config('frontend-transition.qa_tools'),
        'routes' => [
            'logout' => \Illuminate\Support\Facades\Route::has('logout') ? route('logout') : null,
            'login' => \Illuminate\Support\Facades\Route::has('login') ? route('login') : null,
            'cart' => \Illuminate\Support\Facades\Route::has('cart') ? route('cart') : null,
        ],
    ];
@endphp
<script type="application/json" id="ikapi-identity-context">@json($viewer)</script>
<script>
  window.IKAPI_RUNTIME = @json($runtime);
</script>
