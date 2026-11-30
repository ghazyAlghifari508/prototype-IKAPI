<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ProvidesAdminPageData;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/**
 * Administrative community directory and discussion moderation screens. Both read the shared browser demo
 * store (P07) today; community persistence is unassigned until the schema/owner decision (B2 D-29).
 */
class CommunityPageController extends Controller
{
    use ProvidesAdminPageData;

    public function index(): View
    {
        return view('admin.communities', $this->pageData());
    }

    public function discussionModeration(): View
    {
        return view('admin.discussion-moderation', $this->pageData());
    }
}
