<?php

namespace App\Http\Controllers;

use App\Models\ThreatFinding;
use App\Models\UrlScan;
use App\Services\Audit\AuditLogger;
use App\Services\Scanner\WebsiteScannerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class ScansController extends Controller
{
    public function __construct(
        public WebsiteScannerService $scanner,
        public AuditLogger $auditLogger,
    ) {}

    public function index(Request $request): Response
    {
        $scans = UrlScan::query()
            ->with(['submitter:id,name', 'asset:id,asset_tag,name,criticality'])
            ->search($request->input('search'))
            ->filterByVerdict($request->input('verdict'))
            ->filterByStatus($request->input('status'))
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        $verdictCounts = UrlScan::query()
            ->select('verdict', DB::raw('count(*) as total'))
            ->groupBy('verdict')
            ->pluck('total', 'verdict');

        return Inertia::render('scans/Index', [
            'scans' => $scans,
            'verdictCounts' => [
                'total' => UrlScan::count(),
                'critical' => (int) ($verdictCounts['critical'] ?? 0),
                'high' => (int) ($verdictCounts['high'] ?? 0),
                'medium' => (int) ($verdictCounts['medium'] ?? 0),
                'low' => (int) ($verdictCounts['low'] ?? 0),
                'safe' => (int) ($verdictCounts['safe'] ?? 0),
            ],
            'filters' => [
                'search' => $request->input('search'),
                'verdict' => $request->input('verdict'),
                'status' => $request->input('status'),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'string', 'max:2048'],
            'criticality' => ['nullable', 'in:critical,high,medium,low'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $scan = $this->scanner->scanAndPersist(
                submittedUrl: $validated['url'],
                userId: $request->user()?->id,
                assetCriticality: $validated['criticality'] ?? 'medium',
                notes: $validated['notes'] ?? null,
                resolveDns: ! app()->runningUnitTests()
            );
        } catch (InvalidArgumentException $e) {
            return back()
                ->withInput()
                ->withErrors(['url' => $e->getMessage()]);
        }

        return redirect()
            ->route('scans.show', $scan)
            ->with('success', sprintf('Scan %s completed with verdict: %s.', $scan->scan_number, strtoupper($scan->verdict)));
    }

    public function quickScan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'string', 'max:2048'],
        ]);

        try {
            $scan = $this->scanner->scanAndPersist(
                submittedUrl: $validated['url'],
                userId: $request->user()?->id,
                assetCriticality: 'medium',
                notes: 'Public Landing Page Quick Scan',
                resolveDns: ! app()->runningUnitTests()
            );
        } catch (InvalidArgumentException $e) {
            return back()
                ->withInput()
                ->withErrors(['url' => $e->getMessage()]);
        }

        if ($request->user()) {
            return redirect()->route('scans.show', $scan);
        }

        $scan->load('findings.category:id,name');

        return back()->with('quick_scan_result', [
            'scan_number' => $scan->scan_number,
            'normalized_url' => $scan->normalized_url,
            'final_url' => $scan->final_url,
            'domain' => $scan->domain,
            'resolved_ip' => $scan->resolved_ip,
            'http_status_code' => $scan->http_status_code,
            'verdict' => $scan->verdict,
            'risk_score' => $scan->risk_score,
            'findings_count' => $scan->findings_count,
            'completed_at' => $scan->completed_at?->toIso8601String(),
            'summary' => $scan->scan_summary,
            'findings' => $scan->findings->map(static fn (ThreatFinding $finding): array => [
                'title' => $finding->title,
                'description' => $finding->description,
                'severity' => $finding->severity,
                'category' => $finding->category?->name,
            ])->values()->all(),
        ]);
    }

    public function show(UrlScan $scan): Response
    {
        $scan->load([
            'submitter:id,name,email',
            'asset:id,asset_tag,name,url,hostname,ip_address,criticality,status',
            'securityEvents.eventSource:id,name,source_type',
            'findings.category:id,name',
            'findings.riskAssessments' => fn ($q) => $q->orderByDesc('assessed_at')->orderByDesc('id'),
            'findings.incidents:id,incident_number,title,status,severity',
        ]);

        return Inertia::render('scans/Show', [
            'scan' => $scan,
        ]);
    }

    public function escalate(Request $request, UrlScan $scan): RedirectResponse
    {
        $scan->load('findings');

        $userId = $request->user()->id;

        $incidentId = DB::transaction(function () use ($scan, $userId, $request): int {
            $year = now()->year;
            $prefix = sprintf('INC-%d-', $year);
            $latestIncidentNumber = DB::table('incidents')
                ->where('incident_number', 'like', $prefix.'%')
                ->orderByDesc('id')
                ->value('incident_number');

            $sequence = is_string($latestIncidentNumber) && preg_match('/-(\d+)$/', $latestIncidentNumber, $matches)
                ? ((int) $matches[1]) + 1
                : (DB::table('incidents')->count() + 1);

            do {
                $incidentNumber = sprintf('%s%04d', $prefix, $sequence);
                $sequence++;
            } while (DB::table('incidents')->where('incident_number', $incidentNumber)->exists());

            $severity = in_array($scan->verdict, ['critical', 'high', 'medium', 'low'], true)
                ? $scan->verdict
                : 'medium';

            $id = DB::table('incidents')->insertGetId([
                'incident_number' => $incidentNumber,
                'created_by' => $userId,
                'title' => sprintf('Website Threat Incident: %s (%s)', $scan->domain, $scan->scan_number),
                'description' => sprintf(
                    'Escalated from automated URL scan %s for %s (Verdict: %s, Risk Score: %s, Findings: %d).',
                    $scan->scan_number,
                    $scan->normalized_url,
                    strtoupper($scan->verdict),
                    number_format((float) $scan->risk_score, 2),
                    $scan->findings_count
                ),
                'severity' => $severity,
                'status' => 'open',
                'detected_at' => $scan->completed_at ?? now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($scan->findings as $finding) {
                DB::table('incident_findings')->updateOrInsert(
                    [
                        'incident_id' => $id,
                        'finding_id' => $finding->id,
                    ],
                    ['created_at' => now()]
                );
            }

            DB::table('incident_assignments')->insert([
                'incident_id' => $id,
                'user_id' => $userId,
                'assigned_by' => $userId,
                'assigned_at' => now(),
                'unassigned_at' => null,
            ]);

            DB::table('incident_actions')->insert([
                'incident_id' => $id,
                'user_id' => $userId,
                'action_type' => 'investigation',
                'description' => sprintf('Incident escalated from Website Scan %s (%s).', $scan->scan_number, $scan->normalized_url),
                'created_at' => now(),
            ]);

            $this->auditLogger->record(
                action: 'scan.escalated',
                entityType: 'url_scans',
                entityId: $scan->id,
                oldValues: null,
                newValues: [
                    'scan_number' => $scan->scan_number,
                    'incident_id' => $id,
                    'incident_number' => $incidentNumber,
                    'findings_linked' => $scan->findings->count(),
                ],
                request: $request,
                userId: $userId,
            );

            return $id;
        });

        return redirect()->route('operations.incidents.show', ['incident' => $incidentId]);
    }
}
