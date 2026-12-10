<?php

use App\Http\Controllers\Operations\AssetsController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware(['auth', 'verified', 'active'])->prefix('operations')->name('operations.')->group(function () {
    Route::prefix('assets')->name('assets.')->group(function () {
        Route::get('/', function (Request $request) {
            $search = $request->input('search');
            $criticality = $request->input('criticality');
            $status = $request->input('status');

            $assets = DB::table('assets')
                ->leftJoin('users as owner', 'assets.owner_user_id', '=', 'owner.id')
                ->leftJoin('finding_assets', 'assets.id', '=', 'finding_assets.asset_id')
                ->select(
                    'assets.id',
                    'assets.asset_tag',
                    'assets.name',
                    'assets.url',
                    'assets.hostname',
                    'assets.ip_address',
                    'assets.criticality',
                    'assets.status',
                    'owner.name as owner_name',
                    DB::raw('count(distinct finding_assets.finding_id) as findings_count'),
                    DB::raw('(select count(*) from url_scans where url_scans.asset_id = assets.id) as scans_count')
                )
                ->when($search, fn ($q) => $q->where(function ($sub) use ($search) {
                    $sub->where('assets.asset_tag', 'ilike', "%{$search}%")
                        ->orWhere('assets.name', 'ilike', "%{$search}%")
                        ->orWhere('assets.url', 'ilike', "%{$search}%")
                        ->orWhere('assets.hostname', 'ilike', "%{$search}%")
                        ->orWhereRaw('CAST(assets.ip_address AS TEXT) ILIKE ?', ["%{$search}%"]);
                }))
                ->when($criticality, fn ($q) => $q->where('assets.criticality', $criticality))
                ->when($status, fn ($q) => $q->where('assets.status', $status))
                ->groupBy(
                    'assets.id',
                    'assets.asset_tag',
                    'assets.name',
                    'assets.url',
                    'assets.hostname',
                    'assets.ip_address',
                    'assets.criticality',
                    'assets.status',
                    'owner.name'
                )
                ->orderBy('assets.name')
                ->paginate(20)
                ->withQueryString();

            return Inertia::render('operations/assets/Index', [
                'assets' => $assets,
                'filters' => [
                    'search' => $search,
                    'criticality' => $criticality,
                    'status' => $status,
                ],
            ]);
        })->middleware('permission:workspace.view')->name('index');

        Route::get('/{asset}', function (int $asset) {
            $record = DB::table('assets')
                ->leftJoin('users as owner', 'assets.owner_user_id', '=', 'owner.id')
                ->select(
                    'assets.*',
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
        })->whereNumber('asset')->middleware('permission:workspace.view')->name('show');

        Route::get('/{asset}/edit', function (int $asset) {
            $record = DB::table('assets')->where('id', $asset)->first();
            abort_if(! $record, 404);

            $users = DB::table('users')->where('is_active', true)->select('id', 'name', 'email')->orderBy('name')->get();

            return Inertia::render('operations/assets/Edit', [
                'asset' => $record,
                'users' => $users,
            ]);
        })->whereNumber('asset')->middleware('permission:assets.manage')->name('edit');

        Route::put('/{asset}', [AssetsController::class, 'update'])->whereNumber('asset')->middleware('permission:assets.manage')->name('update');
    });
});
