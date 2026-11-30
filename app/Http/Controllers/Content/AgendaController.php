<?php

namespace App\Http\Controllers\Content;

use App\Http\Controllers\Controller;
use App\Support\Fixtures;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Public agenda list and detail. `{event}` must be one of the prototype ids; anything else is a 404
 * instead of the prototype fallback to ev-1. Owners: Lydia (management), Aprila (public display).
 */
class AgendaController extends Controller
{
    public function index(): View
    {
        return view('buyer.agenda.index', [
            'agenda' => Fixtures::get('agenda'),
        ]);
    }

    public function show(Request $request, string $event): View
    {
        $events = Fixtures::get('agenda-detail')['events'];

        abort_unless(isset($events[$event]), 404);

        return view('buyer.agenda.show', [
            'event' => $events[$event],
            'eventId' => $event,
            'events' => $events,
            'agenda' => Fixtures::get('agenda'),
        ]);
    }
}
