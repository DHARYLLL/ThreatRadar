<?php

namespace App\Http\Controllers;

use App\Models\ThreatFinding;
use App\Models\UrlScan;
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
        ]);

        return Inertia::render('scans/Show', [
            'scan' => $scan,
        ]);
    }
}
