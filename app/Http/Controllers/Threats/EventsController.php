<?php

namespace App\Http\Controllers\Threats;

use App\Http\Controllers\Controller;
use App\Models\EventSource;
use App\Models\SecurityEvent;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EventsController extends Controller
{
    public function index(Request $request): Response
    {
        $events = SecurityEvent::query()
            ->with(['eventSource', 'creator', 'findings'])
            ->search($request->input('search'))
            ->filterBySource($request->input('source'))
            ->filterByType($request->input('type'))
            ->when($request->input('sort'), function ($query, $sort) use ($request) {
                $direction = $request->input('direction', 'desc');
                match ($sort) {
                    'external_event_id' => $query->orderBy('external_event_id', $direction),
                    'event_type' => $query->orderBy('event_type', $direction),
                    'occurred_at' => $query->orderBy('occurred_at', $direction),
                    'received_at' => $query->orderBy('received_at', $direction),
                    default => $query->orderBy('received_at', 'desc'),
                };
            }, function ($query) {
                $query->orderBy('received_at', 'desc');
            })
            ->paginate(20)
            ->withQueryString();

        $sources = EventSource::orderBy('name')->get();
        
        // Get unique event types for filter
        $eventTypes = SecurityEvent::distinct()
            ->orderBy('event_type')
            ->pluck('event_type')
            ->filter()
            ->values();

        return Inertia::render('threats/events/Index', [
            'events' => $events,
            'sources' => $sources,
            'eventTypes' => $eventTypes,
            'filters' => [
                'search' => $request->input('search'),
                'source' => $request->input('source'),
                'type' => $request->input('type'),
                'sort' => $request->input('sort'),
                'direction' => $request->input('direction', 'desc'),
            ],
        ]);
    }

    public function show(SecurityEvent $event): Response
    {
        $event->load(['urlScan:id,scan_number,normalized_url,verdict', 'eventSource', 'creator', 'findings.category']);

        return Inertia::render('threats/events/Show', [
            'event' => $event,
        ]);
    }
}
