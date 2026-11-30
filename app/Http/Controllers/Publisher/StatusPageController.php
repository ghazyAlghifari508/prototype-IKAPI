<?php

namespace App\Http\Controllers\Publisher;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/**
 * Publisher application status page (`/status-pendaftaran-penerbit`). `?sesi=` is read by the page
 * script exactly like the prototype; the server does not invent a status.
 * Owner: Fadli (verification decisions: Devina).
 */
class StatusPageController extends Controller
{
    public function show(): View
    {
        return view('auth-demo.publisher-status');
    }
}
