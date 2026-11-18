<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware(['auth', 'verified'])->prefix('integrations')->name('integrations.')->group(function () {
    // 1. Integrations (connectors)
    Route::get('/', function (Request $request) {
        $search = $request->input('search');
        $provider = $request->input('provider');
        $status = $request->input('status');

        $integrations = DB::table('integrations')
            ->leftJoin('event_sources', 'integrations.id', '=', 'event_sources.integration_id')
            ->leftJoin('wazuh_agents', 'integrations.id', '=', 'wazuh_agents.integration_id')
            ->select(
                'integrations.id',
                'integrations.name',
                'integrations.provider',
                'integrations.status',
                'integrations.last_connected_at',
                'integrations.created_at',
                DB::raw('count(distinct event_sources.id) as sources_count'),
                DB::raw('count(distinct wazuh_agents.id) as agents_count')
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
    })->name('index');

    Route::get('/create', function () {
        return Inertia::render('integrations/connectors/Create');
    })->name('create');

    // 2. Event Sources (placed before /{integration} numeric/wildcard route)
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
        })->name('index');

        Route::get('/create', function () {
            $integrations = DB::table('integrations')->select('id', 'name', 'provider')->orderBy('name')->get();

            return Inertia::render('integrations/sources/Create', [
                'integrations' => $integrations,
            ]);
        })->name('create');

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
        })->name('show');

        Route::get('/{source}/edit', function (int $source) {
            $record = DB::table('event_sources')->where('id', $source)->first();
            abort_if(! $record, 404);

            $integrations = DB::table('integrations')->select('id', 'name', 'provider')->orderBy('name')->get();

            return Inertia::render('integrations/sources/Edit', [
                'source' => $record,
                'integrations' => $integrations,
            ]);
        })->name('edit');
    });

    // 3. Wazuh Agents
    Route::prefix('wazuh')->name('wazuh.')->group(function () {
        Route::get('/', function (Request $request) {
            $search = $request->input('search');
            $status = $request->input('status');
            $integrationId = $request->input('integration');

            $agents = DB::table('wazuh_agents')
                ->join('integrations', 'wazuh_agents.integration_id', '=', 'integrations.id')
                ->leftJoin('assets', 'wazuh_agents.asset_id', '=', 'assets.id')
                ->select(
                    'wazuh_agents.id',
                    'wazuh_agents.external_agent_id',
                    'wazuh_agents.name',
                    'wazuh_agents.status',
                    'wazuh_agents.last_keep_alive',
                    'integrations.name as integration_name',
                    'assets.id as asset_id',
                    'assets.name as asset_name',
                    'assets.asset_tag'
                )
                ->when($search, fn ($q) => $q->where(function ($sub) use ($search) {
                    $sub->where('wazuh_agents.name', 'ilike', "%{$search}%")
                        ->orWhere('wazuh_agents.external_agent_id', 'ilike', "%{$search}%")
                        ->orWhere('assets.name', 'ilike', "%{$search}%");
                }))
                ->when($status, fn ($q) => $q->where('wazuh_agents.status', $status))
                ->when($integrationId, fn ($q) => $q->where('wazuh_agents.integration_id', $integrationId))
                ->orderBy('wazuh_agents.name')
                ->paginate(20)
                ->withQueryString();

            $integrations = DB::table('integrations')->select('id', 'name')->orderBy('name')->get();

            return Inertia::render('integrations/wazuh/Index', [
                'agents' => $agents,
                'integrations' => $integrations,
                'filters' => [
                    'search' => $search,
                    'status' => $status,
                    'integration' => $integrationId,
                ],
            ]);
        })->name('index');

        Route::get('/{agent}', function (int $agent) {
            $record = DB::table('wazuh_agents')
                ->join('integrations', 'wazuh_agents.integration_id', '=', 'integrations.id')
                ->leftJoin('assets', 'wazuh_agents.asset_id', '=', 'assets.id')
                ->select(
                    'wazuh_agents.*',
                    'integrations.name as integration_name',
                    'assets.name as asset_name',
                    'assets.asset_tag',
                    'assets.ip_address as asset_ip'
                )
                ->where('wazuh_agents.id', $agent)
                ->first();

            abort_if(! $record, 404);

            $assets = DB::table('assets')
                ->select('id', 'asset_tag', 'name', 'hostname')
                ->orderBy('name')
                ->get();

            return Inertia::render('integrations/wazuh/Show', [
                'agent' => $record,
                'assets' => $assets,
            ]);
        })->name('show');
    });

    // Integration details & edit (numeric constraint so /sources and /wazuh never collide)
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

        $agents = DB::table('wazuh_agents')
            ->where('integration_id', $integration)
            ->select('id', 'external_agent_id', 'name', 'status', 'last_keep_alive')
            ->get();

        return Inertia::render('integrations/connectors/Show', [
            'integration' => $record,
            'sources' => $sources,
            'agents' => $agents,
        ]);
    })->whereNumber('integration')->name('show');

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
    })->whereNumber('integration')->name('edit');
});
