<?php

namespace App\Http\Controllers\Publisher;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Publisher\Concerns\ProvidesPublisherPageData;
use Illuminate\Contracts\View\View;

/**
 * Publisher invoice preview. The prototype ships exactly one invoice sheet, so the demo order id in the
 * URL is echoed for the "back to orders" link and never changes the numbers. Real invoice derivation is
 * B3 C-16 (owners: Devina, Dimas).
 */
class InvoicePageController extends Controller
{
    use ProvidesPublisherPageData;

    public function show(?string $order = null): View
    {
        return view('publisher.invoice', $this->pageData() + ['orderId' => $order]);
    }
}
