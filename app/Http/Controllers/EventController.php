<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(): View
    {
        $events = Event::query()
            ->published()
            ->upcoming()
            ->with('days')
            ->withCount('attendees')
            ->paginate(12);

        // Order by first event day (SQLite / MySQL friendly).
        $events->setCollection(
            $events->getCollection()->sortBy(fn (Event $e) => $e->start_date?->timestamp ?? PHP_INT_MAX)->values()
        );

        return view('events.index', compact('events'));
    }

    public function show(Event $event): View
    {
        abort_unless($event->isPublished(), 404);

        $event->load('days');

        return view('events.show', compact('event'));
    }
}
