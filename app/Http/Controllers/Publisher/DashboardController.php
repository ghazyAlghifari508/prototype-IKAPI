<?php

namespace App\Http\Controllers\Publisher;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Publisher\Concerns\ProvidesPublisherPageData;
use Illuminate\Contracts\View\View;

/**
 * Publisher portal page (view: publisher.dashboard). Extracted mechanically from PublisherController;
 * the URL, route name and view data contract are unchanged. Screen owner: Dimas.
 */
class DashboardController extends Controller
{
    use ProvidesPublisherPageData;

    public function index(): View
    {
        return view('publisher.dashboard', $this->pageData());
    }
}
