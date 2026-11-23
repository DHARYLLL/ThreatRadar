<?php

use App\Http\Controllers\Operations\AssetsController;
use App\Http\Controllers\Operations\IncidentsController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware(['auth', 'verified', 'active'])->prefix('operations')->name('operations.')->group(function () {
    Route::prefix('incidents')->name('incidents.')->group(function () {
        Route::get('/', function (Request $request) {
            $search = $request->input('search');
            $status = $request->input('status');
            $severity = $request->input('severity');

            $incidents = DB::table('incidents')
                ->leftJoin('users as creator', 'incidents.created_by', '=', 'creator.id')
                ->leftJoin('incident_findings', 'incidents.id', '=', 'incident_findings.incident_id')
                ->select(
                    'incidents.id',
                    'incidents.incident_number',
                    'incidents.title',
                    'incidents.severity',
                    'incidents.status',
                    'incidents.detected_at',
                    'incidents.resolved_at',
                    'incidents.closed_at',
                    'incidents.created_at',
                    'creator.name as creator_name',
                    DB::raw('count(incident_findings.finding_id) as findings_count')
                )
                ->when($search, fn ($q) => $q->where(function ($sub) use ($search) {
                    $sub->where('incidents.incident_number', 'ilike', "%{$search}%")
                        ->orWhere('incidents.title', 'ilike', "%{$search}%")
                        ->orWhere('incidents.description', 'ilike', "%{$search}%");
                }))
                ->when($status, fn ($q) => $q->where('incidents.status', $status))
                ->when($severity, fn ($q) => $q->where('incidents.severity', $severity))
                ->groupBy(
                    'incidents.id',
                    'incidents.incident_number',
                    'incidents.title',
                    'incidents.severity',
                    'incidents.status',
                    'incidents.detected_at',
                    'incidents.resolved_at',
                    'incidents.closed_at',
                    'incidents.created_at',
                    'creator.name'
                )
                ->orderByDesc('incidents.detected_at')
                ->paginate(20)
                ->withQueryString();

            $statusCounts = DB::table('incidents')
                ->select('status', DB::raw('count(*) as total'))
                ->groupBy('status')
                ->pluck('total', 'status');

            return Inertia::render('operations/incidents/Index', [
                'incidents' => $incidents,
                'statusCounts' => [
                    'open' => (int) ($statusCounts['open'] ?? 0),
                    'investigating' => (int) ($statusCounts['investigating'] ?? 0),
                    'contained' => (int) ($statusCounts['contained'] ?? 0),
                    'remediating' => (int) ($statusCounts['remediating'] ?? 0),
                    'resolved' => (int) ($statusCounts['resolved'] ?? 0),
                    'closed' => (int) ($statusCounts['closed'] ?? 0),
                ],
                'filters' => [
                    'search' => $search,
                    'status' => $status,
                    'severity' => $severity,
                ],
            ]);
        })->middleware('permission:incidents.view')->name('index');

        Route::get('/create', function () {
            $findings = DB::table('threat_findings')
                ->select('id', 'finding_number', 'title', 'severity', 'status')
                ->orderByDesc('detected_at')
                ->get();

            return Inertia::render('operations/incidents/Create', [
                'findings' => $findings,
            ]);
        })->middleware('permission:incidents.manage|threats.manage')->name('create');

        Route::post('/', [IncidentsController::class, 'store'])->middleware('permission:incidents.manage|threats.manage')->name('store');

        Route::get('/{incident}', function (int $incident) {
            $record = DB::table('incidents')
                ->leftJoin('users as creator', 'incidents.created_by', '=', 'creator.id')
                ->select('incidents.*', 'creator.name as creator_name')
                ->where('incidents.id', $incident)
                ->first();

            abort_if(! $record, 404);

            $findings = DB::table('incident_findings')
                ->join('threat_findings', 'incident_findings.finding_id', '=', 'threat_findings.id')
                ->leftJoin('threat_categories', 'threat_findings.threat_category_id', '=', 'threat_categories.id')
                ->select(
                    'threat_findings.id',
                    'threat_findings.finding_number',
                    'threat_findings.title',
                    'threat_findings.severity',
                    'threat_findings.status',
                    'threat_categories.name as category_name',
                    'incident_findings.created_at as linked_at'
                )
                ->where('incident_findings.incident_id', $incident)
                ->get();

            $assignments = DB::table('incident_assignments')
                ->join('users as responder', 'incident_assignments.user_id', '=', 'responder.id')
                ->leftJoin('users as assigner', 'incident_assignments.assigned_by', '=', 'assigner.id')
                ->select(
                    'incident_assignments.id',
                    'responder.name as responder_name',
                    'responder.email as responder_email',
                    'assigner.name as assigned_by_name',
                    'incident_assignments.assigned_at',
                    'incident_assignments.unassigned_at'
                )
                ->where('incident_assignments.incident_id', $incident)
                ->orderByDesc('incident_assignments.assigned_at')
                ->get();

            $actions = DB::table('incident_actions')
                ->leftJoin('users as actor', 'incident_actions.user_id', '=', 'actor.id')
                ->select(
                    'incident_actions.id',
                    'incident_actions.action_type',
                    'incident_actions.description',
                    'incident_actions.created_at',
                    'actor.name as actor_name'
                )
                ->where('incident_actions.incident_id', $incident)
                ->orderByDesc('incident_actions.created_at')
                ->get();

            $users = DB::table('users')
                ->where('is_active', true)
                ->select('id', 'name', 'email')
                ->orderBy('name')
                ->get();

            return Inertia::render('operations/incidents/Show', [
                'incident' => $record,
                'findings' => $findings,
                'assignments' => $assignments,
                'actions' => $actions,
                'users' => $users,
            ]);
        })->whereNumber('incident')->middleware('permission:incidents.view')->name('show');

        Route::get('/{incident}/edit', function (int $incident) {
            $record = DB::table('incidents')->where('id', $incident)->first();
            abort_if(! $record, 404);

            return Inertia::render('operations/incidents/Edit', [
                'incident' => $record,
            ]);
        })->whereNumber('incident')->middleware('permission:incidents.manage')->name('edit');

        Route::put('/{incident}', [IncidentsController::class, 'update'])->whereNumber('incident')->middleware('permission:incidents.manage')->name('update');
        Route::post('/{incident}/actions', [IncidentsController::class, 'storeAction'])->whereNumber('incident')->middleware('permission:incidents.respond')->name('actions.store');
        Route::post('/{incident}/assignments', [IncidentsController::class, 'assignResponder'])->whereNumber('incident')->middleware('permission:incidents.manage')->name('assignments.store');
        Route::post('/{incident}/assignments/{assignment}/unassign', [IncidentsController::class, 'unassignResponder'])->whereNumber(['incident', 'assignment'])->middleware('permission:incidents.manage')->name('assignments.unassign');
    });

    Route::prefix('assets')->name('assets.')->group(function () {
        Route::get('/', function (Request $request) {
            $search = $request->input('search');
            $type = $request->input('type');
            $criticality = $request->input('criticality');
            $status = $request->input('status');

            $assets = DB::table('assets')
                ->leftJoin('asset_types', 'assets.asset_type_id', '=', 'asset_types.id')
                ->leftJoin('users as owner', 'assets.owner_user_id', '=', 'owner.id')
                ->leftJoin('finding_assets', 'assets.id', '=', 'finding_assets.asset_id')
                ->select(
                    'assets.id',
                    'assets.asset_tag',
                    'assets.name',
                    'assets.hostname',
                    'assets.ip_address',
                    'assets.operating_system',
                    'assets.location',
                    'assets.criticality',
                    'assets.status',
                    'asset_types.name as asset_type_name',
                    'owner.name as owner_name',
                    DB::raw('count(finding_assets.finding_id) as findings_count')
                )
                ->when($search, fn ($q) => $q->where(function ($sub) use ($search) {
                    $sub->where('assets.asset_tag', 'ilike', "%{$search}%")
                        ->orWhere('assets.name', 'ilike', "%{$search}%")
                        ->orWhere('assets.hostname', 'ilike', "%{$search}%")
                        ->orWhereRaw('CAST(assets.ip_address AS TEXT) ILIKE ?', ["%{$search}%"]);
                }))
                ->when($type, fn ($q) => $q->where('assets.asset_type_id', $type))
                ->when($criticality, fn ($q) => $q->where('assets.criticality', $criticality))
                ->when($status, fn ($q) => $q->where('assets.status', $status))
                ->groupBy(
                    'assets.id',
                    'assets.asset_tag',
                    'assets.name',
                    'assets.hostname',
                    'assets.ip_address',
                    'assets.operating_system',
                    'assets.location',
                    'assets.criticality',
                    'assets.status',
                    'asset_types.name',
                    'owner.name'
                )
                ->orderBy('assets.name')
                ->paginate(20)
                ->withQueryString();

            $assetTypes = DB::table('asset_types')->orderBy('name')->get();

            return Inertia::render('operations/assets/Index', [
                'assets' => $assets,
                'assetTypes' => $assetTypes,
                'filters' => [
                    'search' => $search,
                    'type' => $type,
                    'criticality' => $criticality,
                    'status' => $status,
                ],
            ]);
        })->middleware('permission:assets.view')->name('index');

        Route::get('/types', function () {
            $types = DB::table('asset_types')
                ->leftJoin('assets', 'asset_types.id', '=', 'assets.asset_type_id')
                ->select(
                    'asset_types.id',
                    'asset_types.name',
                    'asset_types.description',
                    'asset_types.created_at',
                    DB::raw('count(assets.id) as assets_count')
                )
                ->groupBy('asset_types.id', 'asset_types.name', 'asset_types.description', 'asset_types.created_at')
                ->orderBy('asset_types.name')
                ->get();

            return Inertia::render('operations/assets/Types', [
                'types' => $types,
            ]);
        })->middleware('permission:assets.view')->name('types');

        Route::post('/types', [AssetsController::class, 'storeType'])->middleware('permission:assets.manage')->name('types.store');

        Route::get('/create', function () {
            $assetTypes = DB::table('asset_types')->orderBy('name')->get();
            $users = DB::table('users')->select('id', 'name', 'email')->orderBy('name')->get();

            return Inertia::render('operations/assets/Create', [
                'assetTypes' => $assetTypes,
                'users' => $users,
            ]);
        })->middleware('permission:assets.manage')->name('create');

        Route::post('/', [AssetsController::class, 'store'])->middleware('permission:assets.manage')->name('store');

        Route::get('/{asset}', function (int $asset) {
            $record = DB::table('assets')
                ->leftJoin('asset_types', 'assets.asset_type_id', '=', 'asset_types.id')
                ->leftJoin('users as owner', 'assets.owner_user_id', '=', 'owner.id')
                ->select(
                    'assets.*',
                    'asset_types.name as asset_type_name',
                    'owner.name as owner_name',
                    'owner.email as owner_email'
                )
                ->where('assets.id', $asset)
                ->first();

            abort_if(! $record, 404);

            $findings = DB::table('finding_assets')
                ->join('threat_findings', 'finding_assets.finding_id', '=', 'threat_findings.id')
                ->leftJoin('threat_categories', 'threat_findings.threat_category_id', '=', 'threat_categories.id')
                ->select(
                    'threat_findings.id',
                    'threat_findings.finding_number',
                    'threat_findings.title',
                    'threat_findings.severity',
                    'threat_findings.status',
                    'threat_categories.name as category_name',
                    'finding_assets.relationship_type',
                    'finding_assets.created_at as linked_at'
                )
                ->where('finding_assets.asset_id', $asset)
                ->orderByDesc('threat_findings.detected_at')
                ->get();

            $urlScans = DB::table('url_scans')
                ->where('asset_id', $asset)
                ->select('id', 'scan_number', 'normalized_url', 'verdict', 'risk_score', 'findings_count', 'completed_at')
                ->orderByDesc('created_at')
                ->limit(15)
                ->get();

            return Inertia::render('operations/assets/Show', [
                'asset' => $record,
                'findings' => $findings,
                'urlScans' => $urlScans,
            ]);
        })->whereNumber('asset')->middleware('permission:assets.view')->name('show');

        Route::get('/{asset}/edit', function (int $asset) {
            $record = DB::table('assets')->where('id', $asset)->first();
            abort_if(! $record, 404);

            $assetTypes = DB::table('asset_types')->orderBy('name')->get();
            $users = DB::table('users')->select('id', 'name', 'email')->orderBy('name')->get();

            return Inertia::render('operations/assets/Edit', [
                'asset' => $record,
                'assetTypes' => $assetTypes,
                'users' => $users,
            ]);
        })->whereNumber('asset')->middleware('permission:assets.manage')->name('edit');

        Route::put('/{asset}', [AssetsController::class, 'update'])->whereNumber('asset')->middleware('permission:assets.manage')->name('update');
    });
});
