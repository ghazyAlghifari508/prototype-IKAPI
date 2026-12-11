<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/**
 * Help centre and chatbot pages. FAQ copy lives in `config/faq.php`.
 */
class HelpPageController extends Controller
{
    public function show(): View
    {
        $faqs = config('faq.faqs', []);

        return view('buyer.account.help', [
            'faqs' => is_array($faqs) ? $faqs : [],
        ]);
    }

    public function chatbot(): View
    {
        return view('buyer.help.chatbot');
    }
}
