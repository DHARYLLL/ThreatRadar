<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogsController extends Controller
{
    /**
     * Allowlisted map of audited table names to internal ThreatRadar route names.
     *
     * @var array<string, string>
     */
    private const ENTITY_ROUTES = [
        'url_scans' => 'scans.show',
        'threat_findings' => 'threats.findings.show',
        'incidents' => 'operations.incidents.show',
        'assets' => 'operations.assets.show',
        'users' => 'admin.users.show',
        'roles' => 'admin.roles.show',
    ];

    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $action = trim((string) $request->input('action', ''));
        $entityType = trim((string) $request->input('entity_type', ''));
        $actor = trim((string) $request->input('actor', ''));
        $dateFrom = trim((string) $request->input('date_from', ''));
        $dateTo = trim((string) $request->input('date_to', ''));

        $logs = AuditLog::query()
            ->with('user:id,name,email')
            ->search($search)
            ->filterAction($action !== '' ? $action : null)
            ->filterEntityType($entityType !== '' ? $entityType : null)
            ->filterActor($actor !== '' ? $actor : null)
            ->filterDateRange($dateFrom !== '' ? $dateFrom : null, $dateTo !== '' ? $dateTo : null)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $logs->getCollection()->transform(fn (AuditLog $log): array => [
            'id' => $log->id,
            'action' => $log->action,
            'entity_type' => $log->entity_type,
            'entity_id' => $log->entity_id,
            'entity_url' => $this->resolveEntityUrl($log->entity_type, $log->entity_id, verifyExists: false, newValues: $log->new_values),
            'ip_address' => $log->ip_address,
            'user_agent' => $log->user_agent,
            'created_at' => $log->created_at?->toIso8601String(),
            'actor' => $log->user ? [
                'id' => $log->user->id,
                'name' => $log->user->name,
                'email' => $log->user->email,
            ] : null,
            'has_old_values' => ! empty($log->old_values),
            'has_new_values' => ! empty($log->new_values),
        ]);

        $actions = AuditLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action')
            ->values()
            ->all();

        $entityTypes = AuditLog::query()
            ->whereNotNull('entity_type')
            ->select('entity_type')
            ->distinct()
            ->orderBy('entity_type')
            ->pluck('entity_type')
            ->values()
            ->all();

        $actors = User::query()
            ->orderBy('name')
            ->get(['id', 'name', 'email'])
            ->map(fn (User $u): array => [
                'id' => (string) $u->id,
                'name' => $u->name,
                'email' => $u->email,
            ])
            ->values()
            ->all();

        return Inertia::render('admin/audit-logs/Index', [
            'logs' => $logs,
            'summary' => [
                'total' => AuditLog::count(),
                'last_24h' => AuditLog::where('created_at', '>=', now()->subDay())->count(),
                'unique_actors' => AuditLog::whereNotNull('user_id')->distinct()->count('user_id'),
                'system_events' => AuditLog::whereNull('user_id')->count(),
            ],
            'options' => [
                'actions' => $actions,
                'entityTypes' => $entityTypes,
                'actors' => $actors,
            ],
            'filters' => [
                'search' => $search !== '' ? $search : null,
                'action' => $action !== '' ? $action : null,
                'entity_type' => $entityType !== '' ? $entityType : null,
                'actor' => $actor !== '' ? $actor : null,
                'date_from' => $dateFrom !== '' ? $dateFrom : null,
                'date_to' => $dateTo !== '' ? $dateTo : null,
            ],
        ]);
    }

    public function show(AuditLog $auditLog): Response
    {
        $auditLog->load('user:id,name,email');

        $oldValues = is_array($auditLog->old_values) ? $auditLog->old_values : [];
        $newValues = is_array($auditLog->new_values) ? $auditLog->new_values : [];
        $allKeys = array_values(array_unique(array_merge(array_keys($oldValues), array_keys($newValues))));

        $diffRows = [];
        foreach ($allKeys as $key) {
            $hasBefore = array_key_exists($key, $oldValues);
            $hasAfter = array_key_exists($key, $newValues);
            $beforeVal = $hasBefore ? $oldValues[$key] : null;
            $afterVal = $hasAfter ? $newValues[$key] : null;

            $diffRows[] = [
                'key' => (string) $key,
                'before' => $hasBefore ? $this->stringifyValue($beforeVal) : null,
                'after' => $hasAfter ? $this->stringifyValue($afterVal) : null,
                'changed' => ! $hasBefore || ! $hasAfter || $beforeVal !== $afterVal,
            ];
        }

        return Inertia::render('admin/audit-logs/Show', [
            'log' => [
                'id' => $auditLog->id,
                'action' => $auditLog->action,
                'entity_type' => $auditLog->entity_type,
                'entity_id' => $auditLog->entity_id,
                'entity_url' => $this->resolveEntityUrl($auditLog->entity_type, $auditLog->entity_id, verifyExists: true, newValues: $auditLog->new_values),
                'old_values' => $auditLog->old_values,
                'new_values' => $auditLog->new_values,
                'ip_address' => $auditLog->ip_address,
                'user_agent' => $auditLog->user_agent,
                'created_at' => $auditLog->created_at?->toIso8601String(),
                'actor' => $auditLog->user ? [
                    'id' => $auditLog->user->id,
                    'name' => $auditLog->user->name,
                    'email' => $auditLog->user->email,
                ] : null,
            ],
            'diffRows' => $diffRows,
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $newValues
     */
    private function resolveEntityUrl(?string $entityType, ?int $entityId, bool $verifyExists, ?array $newValues = null): ?string
    {
        if ($entityType === 'risk_assessments') {
            $findingId = is_array($newValues) && isset($newValues['finding_id'])
                ? (int) $newValues['finding_id']
                : ($entityId ? (int) DB::table('risk_assessments')->where('id', $entityId)->value('finding_id') : 0);

            if ($findingId <= 0) {
                return null;
            }

            if ($verifyExists && ! DB::table('threat_findings')->where('id', $findingId)->exists()) {
                return null;
            }

            return route('threats.findings.show', $findingId);
        }

        if (! $entityType || ! $entityId || ! isset(self::ENTITY_ROUTES[$entityType])) {
            return null;
        }

        if ($verifyExists && ! DB::table($entityType)->where('id', $entityId)->exists()) {
            return null;
        }

        return route(self::ENTITY_ROUTES[$entityType], $entityId);
    }

    private function stringifyValue(mixed $value): string
    {
        if ($value === null) {
            return 'null';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        return (string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
