<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * GET registration page (buyer + publisher tabs). The submit endpoints are
 * `Auth\RegisterController@storeBuyer` and `Auth\PublisherRegisterController@store`.
 * Owner: Fadli.
 */
class RegisterPageController extends Controller
{
    public function show(Request $request): View
    {
        // After a failed submit the form that was posted wins, so the right tab (and step) reopens with its errors.
        $form = old('_form', $request->query('role'));

        return view('auth-demo.register', [
            'initialRole' => $form === 'publisher' ? 'publisher' : 'buyer',
        ]);
    }
}
