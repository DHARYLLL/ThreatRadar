<?php

namespace App\Http\Controllers\Threats;

use App\Http\Controllers\Controller;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CorrelationController extends Controller
{
    public function __construct(
        public AuditLogger $auditLogger,
    ) {}

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'status' => ['required', 'in:proposed,under_review,confirmed,rejected,closed'],
            'description' => ['nullable', 'string'],
            'correlation_reason' => ['nullable', 'string'],
            'finding_ids' => ['required', 'array', 'min:1'],
            'finding_ids.*' => ['integer', 'exists:threat_findings,id'],
        ]);

        $userId = $request->user()->id;
        $now = now();
        $isReviewed = in_array($validated['status'], ['confirmed', 'rejected', 'closed'], true);

        $groupId = DB::transaction(function () use ($validated, $userId, $now, $isReviewed, $request): int {
            $year = now()->year;
            $last = DB::table('correlation_groups')->whereYear('created_at', $year)->orderByDesc('id')->value('group_number');
            $seq = $last ? ((int) substr((string) $last, -4)) + 1 : 1;
            $groupNumber = sprintf('CG-%d-%04d', $year, $seq);

            $id = DB::table('correlation_groups')->insertGetId([
                'group_number' => $groupNumber,
                'created_by' => $userId,
                'reviewed_by' => $isReviewed ? $userId : null,
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'status' => $validated['status'],
                'reviewed_at' => $isReviewed ? $now : null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($validated['finding_ids'] as $findingId) {
                DB::table('correlation_findings')->updateOrInsert(
                    [
                        'correlation_group_id' => $id,
                        'finding_id' => (int) $findingId,
                    ],
                    [
                        'correlation_reason' => $validated['correlation_reason'] ?? null,
                        'added_at' => $now,
                    ]
                );
            }

            DB::table('audit_logs')->insert([
                'user_id' => $userId,
                'action' => 'correlation_group.created',
                'entity_type' => 'correlation_groups',
                'entity_id' => $id,
                'old_values' => null,
                'new_values' => json_encode([
                    'group_number' => $groupNumber,
                    'name' => $validated['name'],
                    'status' => $validated['status'],
                    'findings_count' => count($validated['finding_ids']),
                ]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => $now,
            ]);

            return $id;
        });

        return redirect()
            ->route('threats.correlation.show', $groupId)
            ->with('success', 'Correlation group created successfully.');
    }

    public function updateReview(Request $request, int $group): RedirectResponse
    {
        $existing = DB::table('correlation_groups')->where('id', $group)->first();
        abort_if(! $existing, 404);

        $validated = $request->validate([
            'status' => ['required', 'in:proposed,under_review,confirmed,rejected,closed'],
            'description' => ['nullable', 'string'],
        ]);

        $userId = $request->user()->id;
        $now = now();

        DB::transaction(function () use ($group, $existing, $validated, $userId, $now, $request): void {
            DB::table('correlation_groups')->where('id', $group)->update([
                'status' => $validated['status'],
                'description' => array_key_exists('description', $validated) && $validated['description'] !== null
                    ? $validated['description']
                    : $existing->description,
                'reviewed_by' => $userId,
                'reviewed_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('audit_logs')->insert([
                'user_id' => $userId,
                'action' => 'correlation_group.reviewed',
                'entity_type' => 'correlation_groups',
                'entity_id' => $group,
                'old_values' => json_encode(['status' => $existing->status]),
                'new_values' => json_encode(['status' => $validated['status']]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => $now,
            ]);
        });

        return back()->with('success', "Correlation group marked as '{$validated['status']}'.");
    }

    public function attachFinding(Request $request, int $group): RedirectResponse
    {
        $existing = DB::table('correlation_groups')->where('id', $group)->first();
        abort_if(! $existing, 404);

        $validated = $request->validate([
            'finding_id' => ['required', 'integer', 'exists:threat_findings,id'],
            'correlation_reason' => ['nullable', 'string'],
        ]);

        $now = now();

        DB::table('correlation_findings')->updateOrInsert(
            [
                'correlation_group_id' => $group,
                'finding_id' => (int) $validated['finding_id'],
            ],
            [
                'correlation_reason' => $validated['correlation_reason'] ?? null,
                'added_at' => $now,
            ]
        );

        $this->auditLogger->record(
            action: 'correlation_group.finding_attached',
            entityType: 'correlation_groups',
            entityId: $group,
            oldValues: null,
            newValues: [
                'finding_id' => (int) $validated['finding_id'],
                'correlation_reason' => $validated['correlation_reason'] ?? null,
            ],
            request: $request,
        );

        return back()->with('success', 'Finding linked to correlation group.');
    }

    public function detachFinding(Request $request, int $group, int $finding): RedirectResponse
    {
        DB::table('correlation_findings')
            ->where('correlation_group_id', $group)
            ->where('finding_id', $finding)
            ->delete();

        $this->auditLogger->record(
            action: 'correlation_group.finding_detached',
            entityType: 'correlation_groups',
            entityId: $group,
            oldValues: ['finding_id' => $finding],
            newValues: null,
            request: $request,
        );

        return back()->with('success', 'Finding removed from correlation group.');
    }
}
