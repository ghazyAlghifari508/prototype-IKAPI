<?php

namespace App\Http\Controllers\Publisher;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Publisher\Concerns\ProvidesPublisherPageData;
use Illuminate\Contracts\View\View;

/**
 * Publisher portal page (view: publisher.settings). Extracted mechanically from PublisherController;
 * the URL, route name and view data contract are unchanged. Screen owner: Dimas.
 */
class ProfileSettingsPageController extends Controller
{
    use ProvidesPublisherPageData;

    public function index(): View
    {
        return view('publisher.settings', $this->pageData());
    }
}
