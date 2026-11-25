<?php

namespace App\Services\Reports;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class SecurityReportService
{
    public const DATASETS = ['overview', 'scans', 'findings', 'incidents', 'assets'];

    /**
     * Normalize incoming filter parameters into a consistent report filter map.
     *
     * @param  array<string, mixed>  $raw
     * @return array{
     *     dataset: string,
     *     date_from: string|null,
     *     date_to: string|null,
     *     severity: string|null,
     *     risk_level: string|null,
     *     status: string|null,
     *     verdict: string|null,
     *     category_id: int|null,
     *     criticality: string|null
     * }
     */
    public function normalizeFilters(array $raw): array
    {
        $dataset = (string) ($raw['dataset'] ?? 'overview');
        if (! in_array($dataset, self::DATASETS, true)) {
            $dataset = 'overview';
        }

        return [
            'dataset' => $dataset,
            'date_from' => $this->nonEmptyString($raw['date_from'] ?? null),
            'date_to' => $this->nonEmptyString($raw['date_to'] ?? null),
            'severity' => $this->nonEmptyString($raw['severity'] ?? null),
            'risk_level' => $this->nonEmptyString($raw['risk_level'] ?? null),
            'status' => $this->nonEmptyString($raw['status'] ?? null),
            'verdict' => $this->nonEmptyString($raw['verdict'] ?? null),
            'category_id' => ! empty($raw['category_id']) ? (int) $raw['category_id'] : null,
            'criticality' => $this->nonEmptyString($raw['criticality'] ?? null),
        ];
    }

    /**
     * Compute live PostgreSQL operational & executive summary metrics.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function overview(array $filters): array
    {
        $scansBase = $this->applyDateFilter(DB::table('url_scans'), 'url_scans.created_at', $filters)
            ->when($filters['verdict'], fn ($q, $v) => $q->where('url_scans.verdict', $v));

        $findingsBase = $this->findingsQuery($filters);
        $incidentsBase = $this->incidentsQuery($filters);
        $assetsBase = $this->assetsQuery($filters);

        $riskBase = $this->applyDateFilter(DB::table('risk_assessments'), 'risk_assessments.assessed_at', $filters)
            ->when($filters['risk_level'], fn ($q, $lvl) => $q->where('risk_assessments.risk_level', $lvl));

        $avgRisk = (clone $scansBase)->whereNotNull('url_scans.risk_score')->avg('url_scans.risk_score');

        $resolvedDurations = (clone $incidentsBase)
            ->whereNotNull('incidents.resolved_at')
            ->whereNotNull('incidents.detected_at')
            ->get(['incidents.detected_at', 'incidents.resolved_at']);

        $mttrHours = null;
        if ($resolvedDurations->isNotEmpty()) {
            $totalHours = $resolvedDurations->sum(function (object $row): float {
                $detected = Carbon::parse($row->detected_at);
                $resolved = Carbon::parse($row->resolved_at);

                return max(0.0, $detected->diffInSeconds($resolved) / 3600);
            });
            $mttrHours = round($totalHours / $resolvedDurations->count(), 2);
        }

        $scansByVerdict = (clone $scansBase)
            ->select('url_scans.verdict as label', DB::raw('count(*) as total'))
            ->groupBy('url_scans.verdict')
            ->pluck('total', 'label')
            ->all();

        $findingsBySeverity = (clone $findingsBase)
            ->select('threat_findings.severity as label', DB::raw('count(*) as total'))
            ->groupBy('threat_findings.severity')
            ->pluck('total', 'label')
            ->all();

        $findingsByCategory = DB::table('threat_categories')
            ->leftJoin('threat_findings', function ($join) use ($filters): void {
                $join->on('threat_categories.id', '=', 'threat_findings.threat_category_id');
                if ($filters['date_from']) {
                    $join->where('threat_findings.detected_at', '>=', Carbon::parse($filters['date_from'])->startOfDay());
                }
                if ($filters['date_to']) {
                    $join->where('threat_findings.detected_at', '<=', Carbon::parse($filters['date_to'])->endOfDay());
                }
                if ($filters['severity']) {
                    $join->where('threat_findings.severity', $filters['severity']);
                }
            })
            ->select('threat_categories.name', DB::raw('count(threat_findings.id) as total'))
            ->groupBy('threat_categories.id', 'threat_categories.name')
            ->orderByDesc('total')
            ->orderBy('threat_categories.name')
            ->get()
            ->map(fn (object $r): array => ['name' => $r->name, 'total' => (int) $r->total])
            ->all();

        $riskByLevel = (clone $riskBase)
            ->select('risk_assessments.risk_level as label', DB::raw('count(*) as total'))
            ->groupBy('risk_assessments.risk_level')
            ->pluck('total', 'label')
            ->all();

        $incidentsByStatus = (clone $incidentsBase)
            ->select('incidents.status as label', DB::raw('count(*) as total'))
            ->groupBy('incidents.status')
            ->pluck('total', 'label')
            ->all();

        $topDomains = (clone $scansBase)
            ->select(
                'url_scans.domain',
                DB::raw('count(*) as scans_count'),
                DB::raw('coalesce(sum(url_scans.findings_count), 0) as findings_total'),
                DB::raw('max(url_scans.risk_score) as max_risk_score'),
                DB::raw('max(url_scans.completed_at) as last_scanned_at')
            )
            ->groupBy('url_scans.domain')
            ->orderByDesc('findings_total')
            ->orderByDesc('max_risk_score')
            ->limit(10)
            ->get()
            ->map(fn (object $r): array => [
                'domain' => $r->domain,
                'scans_count' => (int) $r->scans_count,
                'findings_total' => (int) $r->findings_total,
                'max_risk_score' => $r->max_risk_score !== null ? round((float) $r->max_risk_score, 2) : null,
                'last_scanned_at' => $r->last_scanned_at,
            ])
            ->all();

        $criticalHighCount = (int) ($findingsBySeverity['critical'] ?? 0) + (int) ($findingsBySeverity['high'] ?? 0);

        return [
            'kpis' => [
                'total_scans' => (clone $scansBase)->count(),
                'total_findings' => (clone $findingsBase)->count(),
                'critical_high_findings' => $criticalHighCount,
                'average_risk_score' => $avgRisk !== null ? round((float) $avgRisk, 2) : null,
                'active_incidents' => (clone $incidentsBase)->whereNotIn('incidents.status', ['resolved', 'closed'])->count(),
                'resolved_incidents' => (clone $incidentsBase)->whereIn('incidents.status', ['resolved', 'closed'])->count(),
                'mttr_hours' => $mttrHours,
                'monitored_assets' => (clone $assetsBase)->count(),
            ],
            'scans_by_verdict' => [
                'critical' => (int) ($scansByVerdict['critical'] ?? 0),
                'high' => (int) ($scansByVerdict['high'] ?? 0),
                'medium' => (int) ($scansByVerdict['medium'] ?? 0),
                'low' => (int) ($scansByVerdict['low'] ?? 0),
                'safe' => (int) ($scansByVerdict['safe'] ?? 0),
            ],
            'findings_by_severity' => [
                'critical' => (int) ($findingsBySeverity['critical'] ?? 0),
                'high' => (int) ($findingsBySeverity['high'] ?? 0),
                'medium' => (int) ($findingsBySeverity['medium'] ?? 0),
                'low' => (int) ($findingsBySeverity['low'] ?? 0),
            ],
            'findings_by_category' => $findingsByCategory,
            'risk_by_level' => [
                'critical' => (int) ($riskByLevel['critical'] ?? 0),
                'high' => (int) ($riskByLevel['high'] ?? 0),
                'medium' => (int) ($riskByLevel['medium'] ?? 0),
                'low' => (int) ($riskByLevel['low'] ?? 0),
            ],
            'incidents_by_status' => [
                'open' => (int) ($incidentsByStatus['open'] ?? 0),
                'investigating' => (int) ($incidentsByStatus['investigating'] ?? 0),
                'contained' => (int) ($incidentsByStatus['contained'] ?? 0),
                'remediating' => (int) ($incidentsByStatus['remediating'] ?? 0),
                'resolved' => (int) ($incidentsByStatus['resolved'] ?? 0),
                'closed' => (int) ($incidentsByStatus['closed'] ?? 0),
            ],
            'top_domains' => $topDomains,
        ];
    }

    /**
     * Paginate the currently selected dataset tab.
     *
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, mixed>|null
     */
    public function paginateDataset(string $dataset, array $filters, int $perPage = 20): ?LengthAwarePaginator
    {
        return match ($dataset) {
            'scans' => $this->scansReportQuery($filters)->paginate($perPage)->withQueryString(),
            'findings' => $this->findingsReportQuery($filters)->paginate($perPage)->withQueryString(),
            'incidents' => $this->incidentsReportQuery($filters)->paginate($perPage)->withQueryString(),
            'assets' => $this->assetsReportQuery($filters)->paginate($perPage)->withQueryString(),
            default => null,
        };
    }

    /**
     * Fetch headings + tabular rows for CSV/PDF export of any dataset.
     *
     * @param  array<string, mixed>  $filters
     * @return array{dataset: string, title: string, headers: list<string>, rows: list<list<string>>}
     */
    public function exportData(string $dataset, array $filters, int $limit = 1000): array
    {
        $resolvedDataset = $dataset === 'overview' ? 'findings' : $dataset;

        return match ($resolvedDataset) {
            'scans' => [
                'dataset' => 'scans',
                'title' => 'Website URL Scans Report',
                'headers' => ['Scan #', 'Domain', 'Normalized URL', 'Verdict', 'Risk Score', 'Findings', 'HTTP Status', 'Resolved IP', 'Submitted By', 'Completed At'],
                'rows' => array_values($this->scansReportQuery($filters)
                    ->limit($limit)
                    ->get()
                    ->map(fn (object $r): array => [
                        (string) $r->scan_number,
                        (string) $r->domain,
                        (string) $r->normalized_url,
                        strtoupper((string) $r->verdict),
                        $r->risk_score !== null ? number_format((float) $r->risk_score, 2) : '-',
                        (string) $r->findings_count,
                        $r->http_status_code !== null ? (string) $r->http_status_code : '-',
                        (string) ($r->resolved_ip ?? '-'),
                        (string) ($r->submitter_name ?? 'Guest / Public'),
                        (string) ($r->completed_at ?? $r->created_at ?? '-'),
                    ])->all()),
            ],
            'incidents' => [
                'dataset' => 'incidents',
                'title' => 'Security Incidents Report',
                'headers' => ['Incident #', 'Title', 'Severity', 'Status', 'Linked Findings', 'Created By', 'Detected At', 'Resolved At', 'Closed At'],
                'rows' => array_values($this->incidentsReportQuery($filters)
                    ->select(
                        'incidents.incident_number',
                        'incidents.title',
                        'incidents.severity',
                        'incidents.status',
                        'creator.name as creator_name',
                        'incidents.detected_at',
                        'incidents.resolved_at',
                        'incidents.closed_at',
                        DB::raw('(select count(*) from incident_findings where incident_findings.incident_id = incidents.id) as findings_count')
                    )
                    ->orderByDesc('incidents.detected_at')
                    ->limit($limit)
                    ->get()
                    ->map(fn (object $r): array => [
                        (string) $r->incident_number,
                        (string) $r->title,
                        strtoupper((string) $r->severity),
                        ucwords(str_replace('_', ' ', (string) $r->status)),
                        (string) $r->findings_count,
                        (string) ($r->creator_name ?? 'System'),
                        (string) ($r->detected_at ?? '-'),
                        (string) ($r->resolved_at ?? '-'),
                        (string) ($r->closed_at ?? '-'),
                    ])->all()),
            ],
            'assets' => [
                'dataset' => 'assets',
                'title' => 'Monitored Website Assets Report',
                'headers' => ['Asset Tag', 'Name', 'Type', 'Hostname', 'URL', 'IP Address', 'Criticality', 'Status', 'Scans', 'Findings'],
                'rows' => array_values($this->assetsReportQuery($filters)
                    ->limit($limit)
                    ->get()
                    ->map(fn (object $r): array => [
                        (string) ($r->asset_tag ?? '-'),
                        (string) $r->name,
                        (string) ($r->asset_type_name ?? '-'),
                        (string) ($r->hostname ?? '-'),
                        (string) ($r->url ?? '-'),
                        (string) ($r->ip_address ?? '-'),
                        strtoupper((string) $r->criticality),
                        ucwords((string) $r->status),
                        (string) $r->scans_count,
                        (string) $r->findings_count,
                    ])->all()),
            ],
            default => [
                'dataset' => 'findings',
                'title' => 'Automated Threat Findings Report',
                'headers' => ['Finding #', 'Title', 'Category', 'Severity', 'Status', 'Source Scan', 'Latest Risk Score', 'Detected At'],
                'rows' => array_values($this->findingsReportQuery($filters)
                    ->limit($limit)
                    ->get()
                    ->map(fn (object $r): array => [
                        (string) $r->finding_number,
                        (string) $r->title,
                        (string) ($r->category_name ?? '-'),
                        strtoupper((string) $r->severity),
                        ucwords(str_replace('_', ' ', (string) $r->status)),
                        (string) ($r->scan_number ?? '-'),
                        $r->latest_risk_score !== null ? number_format((float) $r->latest_risk_score, 2) : '-',
                        (string) ($r->detected_at ?? '-'),
                    ])->all()),
            ],
        };
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function scansReportQuery(array $filters): Builder
    {
        return $this->applyDateFilter(
            DB::table('url_scans')
                ->leftJoin('users as submitter', 'url_scans.submitted_by_user_id', '=', 'submitter.id'),
            'url_scans.created_at',
            $filters
        )
            ->when($filters['verdict'], fn ($q, $v) => $q->where('url_scans.verdict', $v))
            ->when($filters['status'], fn ($q, $s) => $q->where('url_scans.status', $s))
            ->select(
                'url_scans.id',
                'url_scans.scan_number',
                'url_scans.domain',
                'url_scans.normalized_url',
                'url_scans.verdict',
                'url_scans.risk_score',
                'url_scans.findings_count',
                'url_scans.http_status_code',
                'url_scans.resolved_ip',
                'url_scans.status',
                'url_scans.completed_at',
                'url_scans.created_at',
                'submitter.name as submitter_name'
            )
            ->orderByDesc('url_scans.created_at');
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function findingsQuery(array $filters): Builder
    {
        $query = $this->applyDateFilter(DB::table('threat_findings'), 'threat_findings.detected_at', $filters)
            ->when($filters['severity'], fn ($q, $sev) => $q->where('threat_findings.severity', $sev))
            ->when($filters['status'], fn ($q, $st) => $q->where('threat_findings.status', $st))
            ->when($filters['category_id'], fn ($q, $cid) => $q->where('threat_findings.threat_category_id', $cid));

        if ($filters['risk_level']) {
            $query->whereExists(function (Builder $sub) use ($filters): void {
                $sub->selectRaw('1')
                    ->from('risk_assessments')
                    ->whereColumn('risk_assessments.finding_id', 'threat_findings.id')
                    ->where('risk_assessments.risk_level', $filters['risk_level']);
            });
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function findingsReportQuery(array $filters): Builder
    {
        return $this->findingsQuery($filters)
            ->leftJoin('threat_categories', 'threat_findings.threat_category_id', '=', 'threat_categories.id')
            ->leftJoin('url_scans', 'threat_findings.url_scan_id', '=', 'url_scans.id')
            ->select(
                'threat_findings.id',
                'threat_findings.finding_number',
                'threat_findings.title',
                'threat_findings.severity',
                'threat_findings.status',
                'threat_findings.detected_at',
                'threat_categories.name as category_name',
                'url_scans.id as scan_id',
                'url_scans.scan_number',
                DB::raw('(select risk_score from risk_assessments where risk_assessments.finding_id = threat_findings.id order by assessed_at desc, id desc limit 1) as latest_risk_score'),
                DB::raw('(select risk_level from risk_assessments where risk_assessments.finding_id = threat_findings.id order by assessed_at desc, id desc limit 1) as latest_risk_level')
            )
            ->orderByDesc('threat_findings.detected_at')
            ->orderByDesc('threat_findings.id');
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function incidentsQuery(array $filters): Builder
    {
        return $this->applyDateFilter(
            DB::table('incidents')->leftJoin('users as creator', 'incidents.created_by', '=', 'creator.id'),
            'incidents.detected_at',
            $filters
        )
            ->when($filters['severity'], fn ($q, $sev) => $q->where('incidents.severity', $sev))
            ->when($filters['status'], fn ($q, $st) => $q->where('incidents.status', $st));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function incidentsReportQuery(array $filters): Builder
    {
        return $this->incidentsQuery($filters)
            ->select(
                'incidents.id',
                'incidents.incident_number',
                'incidents.title',
                'incidents.severity',
                'incidents.status',
                'incidents.detected_at',
                'incidents.resolved_at',
                'incidents.closed_at',
                'creator.name as creator_name',
                DB::raw('(select count(*) from incident_findings where incident_findings.incident_id = incidents.id) as findings_count')
            )
            ->orderByDesc('incidents.detected_at')
            ->orderByDesc('incidents.id');
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function assetsQuery(array $filters): Builder
    {
        return $this->applyDateFilter(DB::table('assets'), 'assets.created_at', $filters)
            ->when($filters['criticality'], fn ($q, $c) => $q->where('assets.criticality', $c))
            ->when($filters['status'], fn ($q, $s) => $q->where('assets.status', $s));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function assetsReportQuery(array $filters): Builder
    {
        return $this->assetsQuery($filters)
            ->leftJoin('asset_types', 'assets.asset_type_id', '=', 'asset_types.id')
            ->select(
                'assets.id',
                'assets.asset_tag',
                'assets.name',
                'assets.url',
                'assets.hostname',
                'assets.ip_address',
                'assets.criticality',
                'assets.status',
                'asset_types.name as asset_type_name',
                DB::raw('(select count(*) from url_scans where url_scans.asset_id = assets.id) as scans_count'),
                DB::raw('(select count(*) from finding_assets where finding_assets.asset_id = assets.id) as findings_count')
            )
            ->orderBy('assets.name');
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyDateFilter(Builder $query, string $column, array $filters): Builder
    {
        if (! empty($filters['date_from'])) {
            $query->where($column, '>=', Carbon::parse((string) $filters['date_from'])->startOfDay());
        }

        if (! empty($filters['date_to'])) {
            $query->where($column, '<=', Carbon::parse((string) $filters['date_to'])->endOfDay());
        }

        return $query;
    }

    private function nonEmptyString(mixed $value): ?string
    {
        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : null;
    }
}
