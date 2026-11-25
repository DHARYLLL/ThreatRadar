<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\ThreatCategory;
use App\Services\Audit\AuditLogger;
use App\Services\Reports\SecurityReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportsController extends Controller
{
    public function __construct(
        public SecurityReportService $reportService,
        public AuditLogger $auditLogger,
    ) {}

    public function index(Request $request): Response
    {
        $filters = $this->reportService->normalizeFilters($request->all());
        $overview = $this->reportService->overview($filters);
        $records = $this->reportService->paginateDataset($filters['dataset'], $filters);

        $categories = ThreatCategory::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('reports/Index', [
            'overview' => $overview,
            'records' => $records,
            'categories' => $categories,
            'filters' => $filters,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $filters = $this->reportService->normalizeFilters($request->all());
        $export = $this->reportService->exportData($filters['dataset'], $filters, limit: 5000);
        $filename = sprintf('threatradar-%s-%s.csv', $export['dataset'], now()->format('Y-m-d'));

        $this->auditLogger->record(
            action: 'report.exported',
            entityType: 'reports',
            entityId: null,
            oldValues: null,
            newValues: [
                'format' => 'csv',
                'dataset' => $export['dataset'],
                'rows_exported' => count($export['rows']),
                'filters' => array_filter($filters, fn ($v): bool => $v !== null && $v !== ''),
            ],
            request: $request,
        );

        return response()->streamDownload(function () use ($export): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM for reliable Excel opening without corrupting headers
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, array_map([$this, 'sanitizeCsvCell'], $export['headers']));

            foreach ($export['rows'] as $row) {
                fputcsv($handle, array_map([$this, 'sanitizeCsvCell'], $row));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportPdf(Request $request): HttpResponse
    {
        $filters = $this->reportService->normalizeFilters($request->all());
        $overview = $this->reportService->overview($filters);
        $export = $this->reportService->exportData($filters['dataset'], $filters, limit: 250);
        $filename = sprintf('threatradar-%s-%s.pdf', $export['dataset'], now()->format('Y-m-d'));

        $this->auditLogger->record(
            action: 'report.exported',
            entityType: 'reports',
            entityId: null,
            oldValues: null,
            newValues: [
                'format' => 'pdf',
                'dataset' => $export['dataset'],
                'rows_exported' => count($export['rows']),
                'filters' => array_filter($filters, fn ($v): bool => $v !== null && $v !== ''),
            ],
            request: $request,
        );

        $actor = $request->user();

        $pdf = Pdf::loadView('reports.pdf', [
            'title' => $export['title'],
            'dataset' => $export['dataset'],
            'generatedAt' => now()->toDayDateTimeString(),
            'generatedBy' => $actor !== null ? $actor->name : 'System',
            'filters' => array_filter($filters, fn ($v, $k): bool => $k !== 'dataset' && $v !== null && $v !== '', ARRAY_FILTER_USE_BOTH),
            'overview' => $overview,
            'headers' => $export['headers'],
            'rows' => $export['rows'],
        ])->setPaper('a4', 'landscape');

        return $pdf->download($filename);
    }

    /**
     * Neutralize potential spreadsheet formula injection in CSV exports.
     */
    private function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && preg_match('/^[=+\-@\t\r]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }
}
