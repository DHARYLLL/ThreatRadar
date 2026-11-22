<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IncidentsController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'severity' => ['required', 'in:critical,high,medium,low'],
            'status' => ['required', 'in:open,investigating,contained,remediating,resolved,closed'],
            'detected_at' => ['nullable', 'date'],
            'finding_ids' => ['nullable', 'array'],
            'finding_ids.*' => ['integer', 'exists:threat_findings,id'],
        ]);

        $userId = $request->user()->id;

        $incidentId = DB::transaction(function () use ($validated, $userId, $request): int {
            $year = now()->year;
            $last = DB::table('incidents')->whereYear('created_at', $year)->orderByDesc('id')->value('incident_number');
            $seq = $last ? ((int) substr((string) $last, -4)) + 1 : 1;
            $incidentNumber = sprintf('INC-%d-%04d', $year, $seq);

            $status = $validated['status'];
            $now = now();

            $id = DB::table('incidents')->insertGetId([
                'incident_number' => $incidentNumber,
                'created_by' => $userId,
                'title' => $validated['title'],
                'description' => $validated['description'],
                'severity' => $validated['severity'],
                'status' => $status,
                'detected_at' => $validated['detected_at'] ?? $now,
                'resolved_at' => in_array($status, ['resolved', 'closed'], true) ? $now : null,
                'closed_at' => $status === 'closed' ? $now : null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($validated['finding_ids'] ?? [] as $findingId) {
                DB::table('incident_findings')->updateOrInsert(
                    ['incident_id' => $id, 'finding_id' => (int) $findingId],
                    ['created_at' => $now]
                );
            }

            DB::table('incident_actions')->insert([
                'incident_id' => $id,
                'user_id' => $userId,
                'action_type' => 'investigation',
                'description' => "Incident {$incidentNumber} declared with status '{$status}'.",
                'created_at' => $now,
            ]);

            DB::table('audit_logs')->insert([
                'user_id' => $userId,
                'action' => 'incident.created',
                'entity_type' => 'incidents',
                'entity_id' => $id,
                'old_values' => null,
                'new_values' => json_encode([
                    'incident_number' => $incidentNumber,
                    'title' => $validated['title'],
                    'severity' => $validated['severity'],
                    'status' => $status,
                ]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => $now,
            ]);

            return $id;
        });

        return redirect()
            ->route('operations.incidents.show', $incidentId)
            ->with('success', 'Security incident declared successfully.');
    }

    public function update(Request $request, int $incident): RedirectResponse
    {
        $existing = DB::table('incidents')->where('id', $incident)->first();
        abort_if(! $existing, 404);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'severity' => ['required', 'in:critical,high,medium,low'],
            'status' => ['required', 'in:open,investigating,contained,remediating,resolved,closed'],
        ]);

        $userId = $request->user()->id;
        $now = now();
        $newStatus = $validated['status'];

        $resolvedAt = $existing->resolved_at;
        if (in_array($newStatus, ['resolved', 'closed'], true) && ! $resolvedAt) {
            $resolvedAt = $now;
        }

        $closedAt = $existing->closed_at;
        if ($newStatus === 'closed' && ! $closedAt) {
            $closedAt = $now;
        } elseif ($newStatus !== 'closed') {
            $closedAt = null;
        }

        DB::transaction(function () use ($incident, $existing, $validated, $newStatus, $resolvedAt, $closedAt, $userId, $now, $request): void {
            DB::table('incidents')->where('id', $incident)->update([
                'title' => $validated['title'],
                'description' => $validated['description'],
                'severity' => $validated['severity'],
                'status' => $newStatus,
                'resolved_at' => $resolvedAt,
                'closed_at' => $closedAt,
                'updated_at' => $now,
            ]);

            if ($existing->status !== $newStatus) {
                DB::table('incident_actions')->insert([
                    'incident_id' => $incident,
                    'user_id' => $userId,
                    'action_type' => $newStatus === 'closed' || $newStatus === 'resolved' ? 'resolution' : 'status_change',
                    'description' => "Incident status transitioned from '{$existing->status}' to '{$newStatus}'.",
                    'created_at' => $now,
                ]);
            }

            DB::table('audit_logs')->insert([
                'user_id' => $userId,
                'action' => 'incident.updated',
                'entity_type' => 'incidents',
                'entity_id' => $incident,
                'old_values' => json_encode([
                    'title' => $existing->title,
                    'severity' => $existing->severity,
                    'status' => $existing->status,
                ]),
                'new_values' => json_encode($validated),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => $now,
            ]);
        });

        return redirect()
            ->route('operations.incidents.show', $incident)
            ->with('success', "Incident {$existing->incident_number} updated.");
    }

    public function storeAction(Request $request, int $incident): RedirectResponse
    {
        $existing = DB::table('incidents')->where('id', $incident)->first();
        abort_if(! $existing, 404);

        $validated = $request->validate([
            'action_type' => ['required', 'in:investigation,containment,eradication,recovery,communication,note'],
            'description' => ['required', 'string', 'max:2000'],
        ]);

        $userId = $request->user()->id;
        $now = now();

        DB::transaction(function () use ($incident, $validated, $userId, $now, $request): void {
            $actionId = DB::table('incident_actions')->insertGetId([
                'incident_id' => $incident,
                'user_id' => $userId,
                'action_type' => $validated['action_type'],
                'description' => $validated['description'],
                'created_at' => $now,
            ]);

            DB::table('audit_logs')->insert([
                'user_id' => $userId,
                'action' => 'incident.action_logged',
                'entity_type' => 'incident_actions',
                'entity_id' => $actionId,
                'old_values' => null,
                'new_values' => json_encode([
                    'incident_id' => $incident,
                    'action_type' => $validated['action_type'],
                ]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => $now,
            ]);
        });

        return back()->with('success', 'Response action logged to incident timeline.');
    }

    public function assignResponder(Request $request, int $incident): RedirectResponse
    {
        $existing = DB::table('incidents')->where('id', $incident)->first();
        abort_if(! $existing, 404);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $responderId = (int) $validated['user_id'];

        $alreadyActive = DB::table('incident_assignments')
            ->where('incident_id', $incident)
            ->where('user_id', $responderId)
            ->whereNull('unassigned_at')
            ->exists();

        if ($alreadyActive) {
            return back()->with('error', 'That responder is already actively assigned to this incident.');
        }

        $responderName = DB::table('users')->where('id', $responderId)->value('name') ?? "User #{$responderId}";
        $actorId = $request->user()->id;
        $now = now();

        DB::transaction(function () use ($incident, $responderId, $responderName, $actorId, $now, $request): void {
            $assignmentId = DB::table('incident_assignments')->insertGetId([
                'incident_id' => $incident,
                'user_id' => $responderId,
                'assigned_by' => $actorId,
                'assigned_at' => $now,
                'unassigned_at' => null,
            ]);

            DB::table('incident_actions')->insert([
                'incident_id' => $incident,
                'user_id' => $actorId,
                'action_type' => 'assignment',
                'description' => "Assigned responder {$responderName} to incident.",
                'created_at' => $now,
            ]);

            DB::table('audit_logs')->insert([
                'user_id' => $actorId,
                'action' => 'incident.responder_assigned',
                'entity_type' => 'incident_assignments',
                'entity_id' => $assignmentId,
                'old_values' => null,
                'new_values' => json_encode(['incident_id' => $incident, 'user_id' => $responderId]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => $now,
            ]);
        });

        return back()->with('success', "Responder {$responderName} assigned.");
    }

    public function unassignResponder(Request $request, int $incident, int $assignment): RedirectResponse
    {
        $row = DB::table('incident_assignments')
            ->where('id', $assignment)
            ->where('incident_id', $incident)
            ->whereNull('unassigned_at')
            ->first();

        abort_if(! $row, 404);

        $responderName = DB::table('users')->where('id', $row->user_id)->value('name') ?? "User #{$row->user_id}";
        $actorId = $request->user()->id;
        $now = now();

        DB::transaction(function () use ($incident, $assignment, $responderName, $actorId, $now, $request): void {
            DB::table('incident_assignments')
                ->where('id', $assignment)
                ->update(['unassigned_at' => $now]);

            DB::table('incident_actions')->insert([
                'incident_id' => $incident,
                'user_id' => $actorId,
                'action_type' => 'assignment',
                'description' => "Ended active assignment for responder {$responderName}.",
                'created_at' => $now,
            ]);

            DB::table('audit_logs')->insert([
                'user_id' => $actorId,
                'action' => 'incident.responder_unassigned',
                'entity_type' => 'incident_assignments',
                'entity_id' => $assignment,
                'old_values' => json_encode(['unassigned_at' => null]),
                'new_values' => json_encode(['unassigned_at' => $now->toIso8601String()]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => $now,
            ]);
        });

        return back()->with('success', "Assignment ended for {$responderName}.");
    }
}
