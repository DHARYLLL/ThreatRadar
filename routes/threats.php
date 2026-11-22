<?php

use App\Http\Controllers\Threats\CorrelationController;
use App\Http\Controllers\Threats\EventsController;
use App\Http\Controllers\Threats\FindingsController;
use App\Http\Controllers\Threats\RiskAssessmentsController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware(['auth', 'verified'])->prefix('threats')->name('threats.')->group(function () {
    Route::prefix('findings')->name('findings.')->group(function () {
        Route::get('/', [FindingsController::class, 'index'])->name('index');
        Route::get('/create', [FindingsController::class, 'create'])->name('create');
        Route::post('/', [FindingsController::class, 'store'])->name('store');
        Route::get('/{finding}', [FindingsController::class, 'show'])->name('show');
        Route::get('/{finding}/edit', [FindingsController::class, 'edit'])->name('edit');
        Route::put('/{finding}', [FindingsController::class, 'update'])->name('update');
        Route::delete('/{finding}', [FindingsController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('events')->name('events.')->group(function () {
        Route::get('/', [EventsController::class, 'index'])->name('index');
        Route::get('/{event}', [EventsController::class, 'show'])->name('show');
    });

    Route::prefix('correlation')->name('correlation.')->group(function () {
        Route::get('/', function (Request $request) {
            $search = $request->input('search');
            $status = $request->input('status');

            $groups = DB::table('correlation_groups')
                ->leftJoin('users as creator', 'correlation_groups.created_by', '=', 'creator.id')
                ->leftJoin('users as reviewer', 'correlation_groups.reviewed_by', '=', 'reviewer.id')
                ->leftJoin('correlation_findings', 'correlation_groups.id', '=', 'correlation_findings.correlation_group_id')
                ->select(
                    'correlation_groups.id',
                    'correlation_groups.group_number',
                    'correlation_groups.name',
                    'correlation_groups.description',
                    'correlation_groups.status',
                    'correlation_groups.reviewed_at',
                    'correlation_groups.created_at',
                    'creator.name as creator_name',
                    'reviewer.name as reviewer_name',
                    DB::raw('count(correlation_findings.finding_id) as findings_count')
                )
                ->when($search, fn ($q) => $q->where(function ($sub) use ($search) {
                    $sub->where('correlation_groups.group_number', 'ilike', "%{$search}%")
                        ->orWhere('correlation_groups.name', 'ilike', "%{$search}%")
                        ->orWhere('correlation_groups.description', 'ilike', "%{$search}%");
                }))
                ->when($status, fn ($q) => $q->where('correlation_groups.status', $status))
                ->groupBy(
                    'correlation_groups.id',
                    'correlation_groups.group_number',
                    'correlation_groups.name',
                    'correlation_groups.description',
                    'correlation_groups.status',
                    'correlation_groups.reviewed_at',
                    'correlation_groups.created_at',
                    'creator.name',
                    'reviewer.name'
                )
                ->orderByDesc('correlation_groups.created_at')
                ->paginate(20)
                ->withQueryString();

            return Inertia::render('threats/correlation/Index', [
                'groups' => $groups,
                'filters' => [
                    'search' => $search,
                    'status' => $status,
                ],
            ]);
        })->name('index');

        Route::get('/create', function () {
            $findings = DB::table('threat_findings')
                ->leftJoin('threat_categories', 'threat_findings.threat_category_id', '=', 'threat_categories.id')
                ->select(
                    'threat_findings.id',
                    'threat_findings.finding_number',
                    'threat_findings.title',
                    'threat_findings.severity',
                    'threat_findings.status',
                    'threat_categories.name as category_name'
                )
                ->orderByDesc('threat_findings.detected_at')
                ->get();

            return Inertia::render('threats/correlation/Create', [
                'findings' => $findings,
            ]);
        })->name('create');

        Route::post('/', [CorrelationController::class, 'store'])->name('store');

        Route::get('/{group}', function (int $group) {
            $record = DB::table('correlation_groups')
                ->leftJoin('users as creator', 'correlation_groups.created_by', '=', 'creator.id')
                ->leftJoin('users as reviewer', 'correlation_groups.reviewed_by', '=', 'reviewer.id')
                ->select(
                    'correlation_groups.*',
                    'creator.name as creator_name',
                    'reviewer.name as reviewer_name'
                )
                ->where('correlation_groups.id', $group)
                ->first();

            abort_if(! $record, 404);

            $findings = DB::table('correlation_findings')
                ->join('threat_findings', 'correlation_findings.finding_id', '=', 'threat_findings.id')
                ->leftJoin('threat_categories', 'threat_findings.threat_category_id', '=', 'threat_categories.id')
                ->select(
                    'threat_findings.id',
                    'threat_findings.finding_number',
                    'threat_findings.title',
                    'threat_findings.severity',
                    'threat_findings.status',
                    'threat_findings.detected_at',
                    'threat_categories.name as category_name',
                    'correlation_findings.correlation_reason',
                    'correlation_findings.added_at'
                )
                ->where('correlation_findings.correlation_group_id', $group)
                ->orderByDesc('correlation_findings.added_at')
                ->get();

            $availableFindings = DB::table('threat_findings')
                ->whereNotIn('id', $findings->pluck('id'))
                ->select('id', 'finding_number', 'title', 'severity')
                ->orderByDesc('detected_at')
                ->limit(50)
                ->get();

            return Inertia::render('threats/correlation/Show', [
                'group' => $record,
                'findings' => $findings,
                'availableFindings' => $availableFindings,
            ]);
        })->whereNumber('group')->name('show');

        Route::patch('/{group}/review', [CorrelationController::class, 'updateReview'])->whereNumber('group')->name('review');
        Route::post('/{group}/findings', [CorrelationController::class, 'attachFinding'])->whereNumber('group')->name('findings.attach');
        Route::delete('/{group}/findings/{finding}', [CorrelationController::class, 'detachFinding'])->whereNumber(['group', 'finding'])->name('findings.detach');
    });

    Route::prefix('risk')->name('risk.')->group(function () {
        Route::get('/', function (Request $request) {
            $search = $request->input('search');
            $level = $request->input('level');

            $assessments = DB::table('risk_assessments')
                ->join('threat_findings', 'risk_assessments.finding_id', '=', 'threat_findings.id')
                ->leftJoin('finding_assets', 'risk_assessments.finding_asset_id', '=', 'finding_assets.id')
                ->leftJoin('assets', 'finding_assets.asset_id', '=', 'assets.id')
                ->leftJoin('users as assessor', 'risk_assessments.assessed_by', '=', 'assessor.id')
                ->select(
                    'risk_assessments.*',
                    'threat_findings.finding_number',
                    'threat_findings.title as finding_title',
                    'assets.name as asset_name',
                    'assets.asset_tag',
                    'assessor.name as assessor_name'
                )
                ->when($search, fn ($q) => $q->where(function ($sub) use ($search) {
                    $sub->where('threat_findings.finding_number', 'ilike', "%{$search}%")
                        ->orWhere('threat_findings.title', 'ilike', "%{$search}%")
                        ->orWhere('assets.name', 'ilike', "%{$search}%");
                }))
                ->when($level, fn ($q) => $q->where('risk_assessments.risk_level', $level))
                ->orderByDesc('risk_assessments.assessed_at')
                ->paginate(20)
                ->withQueryString();

            $distribution = DB::table('risk_assessments')
                ->select('risk_level', DB::raw('count(*) as total'))
                ->groupBy('risk_level')
                ->pluck('total', 'risk_level');

            return Inertia::render('threats/risk/Index', [
                'assessments' => $assessments,
                'distribution' => [
                    'critical' => (int) ($distribution['critical'] ?? 0),
                    'high' => (int) ($distribution['high'] ?? 0),
                    'medium' => (int) ($distribution['medium'] ?? 0),
                    'low' => (int) ($distribution['low'] ?? 0),
                ],
                'filters' => [
                    'search' => $search,
                    'level' => $level,
                ],
            ]);
        })->name('index');

        Route::get('/create', function (Request $request) {
            $findings = DB::table('threat_findings')
                ->select('id', 'finding_number', 'title', 'severity')
                ->orderByDesc('detected_at')
                ->get();

            $findingAssets = DB::table('finding_assets')
                ->join('assets', 'finding_assets.asset_id', '=', 'assets.id')
                ->select(
                    'finding_assets.id',
                    'finding_assets.finding_id',
                    'finding_assets.relationship_type',
                    'assets.name as asset_name',
                    'assets.asset_tag',
                    'assets.criticality'
                )
                ->get();

            return Inertia::render('threats/risk/Create', [
                'findings' => $findings,
                'findingAssets' => $findingAssets,
                'initialFindingId' => $request->input('finding_id'),
            ]);
        })->name('create');

        Route::post('/', [RiskAssessmentsController::class, 'store'])->name('store');

        Route::get('/{assessment}', function (int $assessment) {
            $record = DB::table('risk_assessments')
                ->join('threat_findings', 'risk_assessments.finding_id', '=', 'threat_findings.id')
                ->leftJoin('finding_assets', 'risk_assessments.finding_asset_id', '=', 'finding_assets.id')
                ->leftJoin('assets', 'finding_assets.asset_id', '=', 'assets.id')
                ->leftJoin('users as assessor', 'risk_assessments.assessed_by', '=', 'assessor.id')
                ->select(
                    'risk_assessments.*',
                    'threat_findings.finding_number',
                    'threat_findings.title as finding_title',
                    'threat_findings.severity as finding_severity',
                    'assets.name as asset_name',
                    'assets.asset_tag',
                    'assessor.name as assessor_name'
                )
                ->where('risk_assessments.id', $assessment)
                ->first();

            abort_if(! $record, 404);

            $history = DB::table('risk_assessments')
                ->leftJoin('finding_assets', 'risk_assessments.finding_asset_id', '=', 'finding_assets.id')
                ->leftJoin('assets', 'finding_assets.asset_id', '=', 'assets.id')
                ->leftJoin('users as assessor', 'risk_assessments.assessed_by', '=', 'assessor.id')
                ->select(
                    'risk_assessments.*',
                    'assets.name as asset_name',
                    'assessor.name as assessor_name'
                )
                ->where('risk_assessments.finding_id', $record->finding_id)
                ->orderByDesc('risk_assessments.assessed_at')
                ->get();

            return Inertia::render('threats/risk/Show', [
                'assessment' => $record,
                'history' => $history,
            ]);
        })->name('show');
    });
});
