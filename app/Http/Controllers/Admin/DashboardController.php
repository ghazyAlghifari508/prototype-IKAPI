<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ProvidesAdminPageData;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/**
 * Administrator portal page (view: admin.dashboard). Extracted mechanically from AdminController;
 * URL, route name and view data contract unchanged. Screen owner: Devina/Lydia per use case.
 */
class DashboardController extends Controller
{
    use ProvidesAdminPageData;

    public function index(): View
    {
        return view('admin.dashboard', $this->pageData());
    }
}
