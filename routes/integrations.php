<?php

use App\Http\Controllers\Integrations\ConnectorsController;
use App\Http\Controllers\Integrations\EventSourcesController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware(['auth', 'verified', 'active'])->prefix('integrations')->name('integrations.')->group(function () {
    // 1. Integrations (Threat Intelligence connectors - VirusTotal)
    Route::get('/', function (Request $request) {
        $search = $request->input('search');
        $provider = $request->input('provider');
        $status = $request->input('status');

        $integrations = DB::table('integrations')
            ->leftJoin('event_sources', 'integrations.id', '=', 'event_sources.integration_id')
            ->select(
                'integrations.id',
                'integrations.name',
                'integrations.provider',
                'integrations.status',
                'integrations.last_connected_at',
                'integrations.created_at',
                DB::raw('count(distinct event_sources.id) as sources_count')
            )
            ->when($search, fn ($q) => $q->where('integrations.name', 'ilike', "%{$search}%"))
            ->when($provider, fn ($q) => $q->where('integrations.provider', $provider))
            ->when($status, fn ($q) => $q->where('integrations.status', $status))
            ->groupBy(
                'integrations.id',
                'integrations.name',
                'integrations.provider',
                'integrations.status',
                'integrations.last_connected_at',
                'integrations.created_at'
            )
            ->orderBy('integrations.name')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('integrations/connectors/Index', [
            'integrations' => $integrations,
            'filters' => [
                'search' => $search,
                'provider' => $provider,
                'status' => $status,
            ],
        ]);
    })->middleware('permission:integrations.view')->name('index');

    Route::get('/create', function () {
        return Inertia::render('integrations/connectors/Create');
    })->middleware('permission:integrations.manage')->name('create');

    Route::post('/', [ConnectorsController::class, 'store'])->middleware('permission:integrations.manage')->name('store');

    // 2. Event Sources (placed before /{integration} numeric route)
    Route::prefix('sources')->name('sources.')->group(function () {
        Route::get('/', function (Request $request) {
            $search = $request->input('search');
            $type = $request->input('type');

            $sources = DB::table('event_sources')
                ->leftJoin('integrations', 'event_sources.integration_id', '=', 'integrations.id')
                ->leftJoin('security_events', 'event_sources.id', '=', 'security_events.event_source_id')
                ->select(
                    'event_sources.id',
                    'event_sources.integration_id',
                    'event_sources.name',
                    'event_sources.source_type',
                    'event_sources.description',
                    'event_sources.created_at',
                    'integrations.name as integration_name',
                    DB::raw('count(security_events.id) as events_count')
                )
                ->when($search, fn ($q) => $q->where(function ($sub) use ($search) {
                    $sub->where('event_sources.name', 'ilike', "%{$search}%")
                        ->orWhere('event_sources.description', 'ilike', "%{$search}%");
                }))
                ->when($type, fn ($q) => $q->where('event_sources.source_type', $type))
                ->groupBy(
                    'event_sources.id',
                    'event_sources.integration_id',
                    'event_sources.name',
                    'event_sources.source_type',
                    'event_sources.description',
                    'event_sources.created_at',
                    'integrations.name'
                )
                ->orderBy('event_sources.name')
                ->paginate(20)
                ->withQueryString();

            return Inertia::render('integrations/sources/Index', [
                'sources' => $sources,
                'filters' => [
                    'search' => $search,
                    'type' => $type,
                ],
            ]);
        })->middleware('permission:integrations.view')->name('index');

        Route::get('/create', function () {
            $integrations = DB::table('integrations')->select('id', 'name', 'provider')->orderBy('name')->get();

            return Inertia::render('integrations/sources/Create', [
                'integrations' => $integrations,
            ]);
        })->middleware('permission:integrations.manage')->name('create');

        Route::post('/', [EventSourcesController::class, 'store'])->middleware('permission:integrations.manage')->name('store');

        Route::get('/{source}', function (int $source) {
            $record = DB::table('event_sources')
                ->leftJoin('integrations', 'event_sources.integration_id', '=', 'integrations.id')
                ->select(
                    'event_sources.*',
                    'integrations.name as integration_name',
                    'integrations.provider as integration_provider'
                )
                ->where('event_sources.id', $source)
                ->first();

            abort_if(! $record, 404);

            $recentEvents = DB::table('security_events')
                ->where('event_source_id', $source)
                ->select('id', 'external_event_id', 'event_type', 'occurred_at', 'received_at')
                ->orderByDesc('received_at')
                ->limit(10)
                ->get();

            return Inertia::render('integrations/sources/Show', [
                'source' => $record,
                'recentEvents' => $recentEvents,
            ]);
        })->whereNumber('source')->middleware('permission:integrations.view')->name('show');

        Route::get('/{source}/edit', function (int $source) {
            $record = DB::table('event_sources')->where('id', $source)->first();
            abort_if(! $record, 404);

            $integrations = DB::table('integrations')->select('id', 'name', 'provider')->orderBy('name')->get();

            return Inertia::render('integrations/sources/Edit', [
                'source' => $record,
                'integrations' => $integrations,
            ]);
        })->whereNumber('source')->middleware('permission:integrations.manage')->name('edit');

        Route::put('/{source}', [EventSourcesController::class, 'update'])->whereNumber('source')->middleware('permission:integrations.manage')->name('update');
    });

    // Integration details & edit (numeric constraint so /sources never collides)
    Route::get('/{integration}', function (int $integration) {
        $record = DB::table('integrations')
            ->select(
                'id',
                'name',
                'provider',
                'status',
                'configuration',
                DB::raw('(credentials IS NOT NULL) as has_credentials'),
                'last_connected_at',
                'created_at',
                'updated_at'
            )
            ->where('id', $integration)
            ->first();

        abort_if(! $record, 404);

        $sources = DB::table('event_sources')
            ->where('integration_id', $integration)
            ->select('id', 'name', 'source_type', 'created_at')
            ->get();

        return Inertia::render('integrations/connectors/Show', [
            'integration' => $record,
            'sources' => $sources,
        ]);
    })->whereNumber('integration')->middleware('permission:integrations.view')->name('show');

    Route::get('/{integration}/edit', function (int $integration) {
        $record = DB::table('integrations')
            ->select(
                'id',
                'name',
                'provider',
                'status',
                'configuration',
                DB::raw('(credentials IS NOT NULL) as has_credentials')
            )
            ->where('id', $integration)
            ->first();

        abort_if(! $record, 404);

        return Inertia::render('integrations/connectors/Edit', [
            'integration' => $record,
        ]);
    })->whereNumber('integration')->middleware('permission:integrations.manage')->name('edit');

    Route::put('/{integration}', [ConnectorsController::class, 'update'])->whereNumber('integration')->middleware('permission:integrations.manage')->name('update');
    Route::post('/{integration}/test', [ConnectorsController::class, 'testConnection'])->whereNumber('integration')->middleware('permission:integrations.manage')->name('test');
});
