<?php

namespace App\Http\Controllers\Threats;

use App\Http\Controllers\Controller;
use App\Models\SecurityEvent;
use App\Models\ThreatCategory;
use App\Models\ThreatFinding;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FindingsController extends Controller
{
    public function index(Request $request): Response
    {
        $findings = ThreatFinding::query()
            ->with(['category', 'creator', 'securityEvent'])
            ->search($request->input('search'))
            ->filterBySeverity($request->input('severity'))
            ->filterByStatus($request->input('status'))
            ->filterByCategory($request->input('category'))
            ->when($request->input('sort'), function ($query, $sort) use ($request) {
                $direction = $request->input('direction', 'desc');
                match ($sort) {
                    'finding_number' => $query->orderBy('finding_number', $direction),
                    'severity' => $query->orderByRaw("
                        CASE severity
                            WHEN 'critical' THEN 1
                            WHEN 'high' THEN 2
                            WHEN 'medium' THEN 3
                            WHEN 'low' THEN 4
                            ELSE 5
                        END {$direction}
                    "),
                    'detected_at' => $query->orderBy('detected_at', $direction),
                    default => $query->orderBy('created_at', 'desc'),
                };
            }, function ($query) {
                $query->orderBy('created_at', 'desc');
            })
            ->paginate(20)
            ->withQueryString();

        $categories = ThreatCategory::orderBy('name')->get();

        return Inertia::render('threats/findings/Index', [
            'findings' => $findings,
            'categories' => $categories,
            'filters' => $request->only(['search', 'severity', 'status', 'category', 'sort', 'direction']),
        ]);
    }

    public function create(): Response
    {
        $categories = ThreatCategory::orderBy('name')->get();
        $events = SecurityEvent::with('eventSource')
            ->orderBy('received_at', 'desc')
            ->limit(50)
            ->get();

        return Inertia::render('threats/findings/Create', [
            'categories' => $categories,
            'events' => $events,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'threat_category_id' => ['required', 'exists:threat_categories,id'],
            'security_event_id' => ['nullable', 'exists:security_events,id'],
            'severity' => ['required', 'in:critical,high,medium,low'],
            'status' => ['required', 'in:new,investigating,confirmed,false_positive,resolved'],
            'detected_at' => ['nullable', 'date'],
        ]);

        $validated['created_by'] = $request->user()->id;

        $finding = ThreatFinding::create($validated);

        return redirect()
            ->route('threats.findings.show', $finding)
            ->with('success', 'Threat finding created successfully.');
    }

    public function show(ThreatFinding $finding): Response
    {
        $finding->load([
            'urlScan:id,scan_number,normalized_url,verdict,risk_score',
            'category',
            'securityEvent.eventSource',
            'creator',
            'assets',
            'riskAssessments.assessor',
            'correlationGroups',
            'incidents',
        ]);

        return Inertia::render('threats/findings/Show', [
            'finding' => $finding,
        ]);
    }

    public function edit(ThreatFinding $finding): Response
    {
        $finding->load(['category', 'securityEvent']);

        $categories = ThreatCategory::orderBy('name')->get();
        $events = SecurityEvent::with('eventSource')
            ->orderBy('received_at', 'desc')
            ->limit(50)
            ->get();

        return Inertia::render('threats/findings/Edit', [
            'finding' => $finding,
            'categories' => $categories,
            'events' => $events,
        ]);
    }

    public function update(Request $request, ThreatFinding $finding): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'threat_category_id' => ['required', 'exists:threat_categories,id'],
            'security_event_id' => ['nullable', 'exists:security_events,id'],
            'severity' => ['required', 'in:critical,high,medium,low'],
            'status' => ['required', 'in:new,investigating,confirmed,false_positive,resolved'],
            'detected_at' => ['nullable', 'date'],
        ]);

        $finding->update($validated);

        return redirect()
            ->route('threats.findings.show', $finding)
            ->with('success', 'Threat finding updated successfully.');
    }

    public function destroy(ThreatFinding $finding): RedirectResponse
    {
        $finding->delete();

        return redirect()
            ->route('threats.findings.index')
            ->with('success', 'Threat finding deleted successfully.');
    }
}
