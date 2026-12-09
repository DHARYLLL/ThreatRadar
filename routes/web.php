<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::inertia('/', 'Welcome')->name('home');

Route::get('dashboard', function () {
    $severityCounts = DB::table('threat_findings')
        ->select('severity', DB::raw('count(*) as total'))
        ->groupBy('severity')
        ->pluck('total', 'severity');

    $riskCounts = DB::table('risk_assessments')
        ->select('risk_level', DB::raw('count(*) as total'))
        ->groupBy('risk_level')
        ->pluck('total', 'risk_level');

    $incidentStatusCounts = DB::table('incidents')
        ->select('status', DB::raw('count(*) as total'))
        ->groupBy('status')
        ->pluck('total', 'status');

    $findingsByCategory = DB::table('threat_categories')
        ->leftJoin('threat_findings', 'threat_categories.id', '=', 'threat_findings.threat_category_id')
        ->select(
            'threat_categories.id',
            'threat_categories.name',
            'threat_categories.description',
            DB::raw('count(threat_findings.id) as findings_count')
        )
        ->groupBy('threat_categories.id', 'threat_categories.name', 'threat_categories.description')
        ->orderBy('threat_categories.id')
        ->get();

    $startDate = now()->subDays(6)->startOfDay();
    $rawTrend = DB::table('security_events')
        ->where('occurred_at', '>=', $startDate)
        ->select(DB::raw('DATE(occurred_at) as day'), DB::raw('count(*) as total'))
        ->groupBy(DB::raw('DATE(occurred_at)'))
        ->pluck('total', 'day');

    $eventTrend = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = now()->subDays($i);
        $key = $date->toDateString();
        $eventTrend[] = [
            'date' => $key,
            'label' => $date->format('M d'),
            'count' => (int) ($rawTrend[$key] ?? 0),
        ];
    }

    $recentEvents = DB::table('security_events')
        ->leftJoin('event_sources', 'security_events.event_source_id', '=', 'event_sources.id')
        ->select(
            'security_events.id',
            'security_events.event_type',
            'security_events.external_event_id',
            'security_events.occurred_at',
            'event_sources.name as source_name'
        )
        ->orderByDesc('security_events.occurred_at')
        ->limit(5)
        ->get();

    $recentFindings = DB::table('threat_findings')
        ->leftJoin('threat_categories', 'threat_findings.threat_category_id', '=', 'threat_categories.id')
        ->select(
            'threat_findings.id',
            'threat_findings.finding_number',
            'threat_findings.title',
            'threat_findings.severity',
            'threat_findings.status',
            'threat_findings.detected_at',
            'threat_categories.name as category_name'
        )
        ->orderByDesc('threat_findings.detected_at')
        ->limit(5)
        ->get();

    $recentIncidents = DB::table('incidents')
        ->select(
            'id',
            'incident_number',
            'title',
            'severity',
            'status',
            'detected_at'
        )
        ->orderByDesc('detected_at')
        ->limit(5)
        ->get();

    $recentScans = DB::table('url_scans')
        ->select(
            'id',
            'scan_number',
            'normalized_url',
            'domain',
            'verdict',
            'risk_score',
            'findings_count',
            'completed_at'
        )
        ->orderByDesc('created_at')
        ->limit(5)
        ->get();

    return Inertia::render('Dashboard', [
        'stats' => [
            'total_scans' => DB::table('url_scans')->count(),
            'total_events' => DB::table('security_events')->count(),
            'total_findings' => DB::table('threat_findings')->count(),
            'critical_findings' => (int) ($severityCounts['critical'] ?? 0),
            'high_findings' => (int) ($severityCounts['high'] ?? 0),
            'medium_findings' => (int) ($severityCounts['medium'] ?? 0),
            'low_findings' => (int) ($severityCounts['low'] ?? 0),
            'active_incidents' => DB::table('incidents')->whereNotIn('status', ['resolved', 'closed'])->count(),
            'total_assets' => DB::table('assets')->count(),
            'total_roles' => DB::table('roles')->count(),
            'total_permissions' => DB::table('permissions')->count(),
            'findings_by_category' => $findingsByCategory,
            'risk_distribution' => [
                'critical' => (int) ($riskCounts['critical'] ?? 0),
                'high' => (int) ($riskCounts['high'] ?? 0),
                'medium' => (int) ($riskCounts['medium'] ?? 0),
                'low' => (int) ($riskCounts['low'] ?? 0),
            ],
            'incident_status_overview' => [
                'open' => (int) ($incidentStatusCounts['open'] ?? 0),
                'investigating' => (int) ($incidentStatusCounts['investigating'] ?? 0),
                'contained' => (int) ($incidentStatusCounts['contained'] ?? 0),
                'remediating' => (int) ($incidentStatusCounts['remediating'] ?? 0),
                'resolved' => (int) ($incidentStatusCounts['resolved'] ?? 0),
                'closed' => (int) ($incidentStatusCounts['closed'] ?? 0),
            ],
            'event_trend' => $eventTrend,
            'recent_scans' => $recentScans,
            'recent_events' => $recentEvents,
            'recent_findings' => $recentFindings,
            'recent_incidents' => $recentIncidents,
        ],
    ]);
})->middleware(['auth', 'verified', 'active', 'permission:workspace.view'])->name('dashboard');

Route::middleware(['auth', 'verified'])->group(function () {
    // Authenticated routes
});

require __DIR__.'/settings.php';
