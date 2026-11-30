<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Support\Fixtures;
use Illuminate\Contracts\View\View;

/**
 * Help centre and chatbot pages. FAQ content stays fixture-backed until its owner lands a
 * persistence contract; B9 does not invent one.
 */
class HelpPageController extends Controller
{
    public function show(): View
    {
        return view('buyer.account.help', [
            'faqs' => Fixtures::get('faq')['faqs'],
        ]);
    }

    public function chatbot(): View
    {
        return view('buyer.help.chatbot');
    }
}
