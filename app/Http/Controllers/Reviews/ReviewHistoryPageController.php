<?php

namespace App\Http\Controllers\Reviews;

use App\Http\Controllers\Controller;
use App\Support\Fixtures;
use Illuminate\Contracts\View\View;

/**
 * Buyer review history page. Review persistence belongs to Falih (B3 C-19).
 */
class ReviewHistoryPageController extends Controller
{
    public function index(): View
    {
        return view('buyer.reviews.index', [
            'reviews' => Fixtures::get('reviews')['reviews'],
        ]);
    }
}
