<?php

namespace App\Http\Controllers\Threats;

use App\Http\Controllers\Controller;
use App\Models\RiskAssessment;
use App\Models\ThreatCategory;
use App\Models\ThreatFinding;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class FindingsController extends Controller
{
    public function __construct(
        public AuditLogger $auditLogger,
    ) {}

    public function index(Request $request): Response
    {
        $riskLevel = $request->input('risk_level');

        $findings = ThreatFinding::query()
            ->with(['category', 'creator', 'securityEvent'])
            ->addSelect([
                'latest_risk_score' => RiskAssessment::select('risk_score')
                    ->whereColumn('finding_id', 'threat_findings.id')
                    ->orderByDesc('assessed_at')
                    ->orderByDesc('id')
                    ->limit(1),
                'latest_risk_level' => RiskAssessment::select('risk_level')
                    ->whereColumn('finding_id', 'threat_findings.id')
                    ->orderByDesc('assessed_at')
                    ->orderByDesc('id')
                    ->limit(1),
            ])
            ->search($request->input('search'))
            ->filterBySeverity($request->input('severity'))
            ->filterByStatus($request->input('status'))
            ->filterByCategory($request->input('category') ? (int) $request->input('category') : null)
            ->when($riskLevel, function ($query, string $level): void {
                $query->whereExists(function ($sub) use ($level): void {
                    $sub->selectRaw('1')
                        ->from('risk_assessments')
                        ->whereColumn('risk_assessments.finding_id', 'threat_findings.id')
                        ->whereRaw('risk_assessments.id = (select id from risk_assessments as ra2 where ra2.finding_id = threat_findings.id order by assessed_at desc, id desc limit 1)')
                        ->where('risk_assessments.risk_level', $level);
                });
            })
            ->when($request->input('sort'), function ($query, $sort) use ($request) {
                $direction = strtolower((string) $request->input('direction', 'desc')) === 'asc' ? 'asc' : 'desc';
                match ($sort) {
                    'finding_number' => $query->orderBy('finding_number', $direction),
                    'severity' => $query->orderByRaw(
                        $direction === 'asc'
                            ? "CASE severity WHEN 'critical' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 WHEN 'low' THEN 4 ELSE 5 END asc"
                            : "CASE severity WHEN 'critical' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 WHEN 'low' THEN 4 ELSE 5 END desc"
                    ),
                    'risk_score' => $query->orderBy('latest_risk_score', $direction),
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
            'filters' => [
                'search' => $request->input('search'),
                'severity' => $request->input('severity'),
                'status' => $request->input('status'),
                'category' => $request->input('category'),
                'risk_level' => $riskLevel,
                'sort' => $request->input('sort'),
                'direction' => $request->input('direction', 'desc'),
            ],
        ]);
    }

    public function show(ThreatFinding $finding): Response
    {
        $finding->load([
            'urlScan:id,scan_number,normalized_url,domain,resolved_ip,verdict,risk_score',
            'category',
            'securityEvent.eventSource',
            'creator',
            'assets',
            'riskAssessments' => fn ($q) => $q->with('assessor:id,name')->orderByDesc('assessed_at')->orderByDesc('id'),
            'incidents',
        ]);

        $findingAssets = DB::table('finding_assets')
            ->join('assets', 'finding_assets.asset_id', '=', 'assets.id')
            ->where('finding_assets.finding_id', $finding->id)
            ->select(
                'finding_assets.id',
                'finding_assets.asset_id',
                'finding_assets.relationship_type',
                'assets.name as asset_name',
                'assets.asset_tag',
                'assets.criticality'
            )
            ->get();

        $relatedScans = collect();
        if ($finding->urlScan) {
            $scan = $finding->urlScan;
            $relatedScans = DB::table('url_scans')
                ->where('id', '!=', $scan->id)
                ->where(function ($q) use ($scan): void {
                    $q->where('domain', $scan->domain);
                    if ($scan->resolved_ip) {
                        $q->orWhere('resolved_ip', $scan->resolved_ip);
                    }
                })
                ->select('id', 'scan_number', 'domain', 'normalized_url', 'resolved_ip', 'verdict', 'risk_score', 'findings_count', 'completed_at')
                ->orderByDesc('created_at')
                ->limit(10)
                ->get()
                ->map(function (object $row) use ($scan): array {
                    return [
                        'id' => $row->id,
                        'scan_number' => $row->scan_number,
                        'domain' => $row->domain,
                        'normalized_url' => $row->normalized_url,
                        'resolved_ip' => $row->resolved_ip,
                        'verdict' => $row->verdict,
                        'risk_score' => $row->risk_score,
                        'findings_count' => $row->findings_count,
                        'completed_at' => $row->completed_at,
                        'match_reason' => $row->domain === $scan->domain ? 'Same Domain' : 'Shared IP',
                    ];
                });
        }

        return Inertia::render('threats/findings/Show', [
            'finding' => $finding,
            'findingAssets' => $findingAssets,
            'relatedScans' => $relatedScans,
        ]);
    }

    public function edit(ThreatFinding $finding): Response
    {
        $finding->load(['category', 'securityEvent.eventSource']);

        $categories = ThreatCategory::orderBy('name')->get();

        return Inertia::render('threats/findings/Edit', [
            'finding' => $finding,
            'categories' => $categories,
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

        $oldValues = $finding->only(['title', 'threat_category_id', 'severity', 'status']);
        $finding->update($validated);

        $this->auditLogger->record(
            action: 'finding.updated',
            entityType: 'threat_findings',
            entityId: $finding->id,
            oldValues: $oldValues,
            newValues: $finding->only(['title', 'threat_category_id', 'severity', 'status']),
            request: $request,
        );

        return redirect()
            ->route('threats.findings.show', $finding)
            ->with('success', 'Threat finding updated successfully.');
    }

    public function destroy(Request $request, ThreatFinding $finding): RedirectResponse
    {
        $snapshot = $finding->only(['finding_number', 'title', 'severity', 'status']);
        $findingId = $finding->id;
        $finding->delete();

        $this->auditLogger->record(
            action: 'finding.deleted',
            entityType: 'threat_findings',
            entityId: $findingId,
            oldValues: $snapshot,
            newValues: null,
            request: $request,
        );

        return redirect()
            ->route('threats.findings.index')
            ->with('success', 'Threat finding deleted successfully.');
    }
}
