<?php

namespace App\Http\Controllers\Integrations;

use App\Http\Controllers\Controller;
use App\Models\EventSource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EventSourcesController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'source_type' => ['required', 'in:url_scanner,virustotal,manual'],
            'integration_id' => ['nullable', 'exists:integrations,id'],
            'description' => ['nullable', 'string'],
        ]);

        $source = DB::transaction(function () use ($validated, $request): EventSource {
            $record = EventSource::create([
                'name' => $validated['name'],
                'source_type' => $validated['source_type'],
                'integration_id' => ! empty($validated['integration_id']) ? (int) $validated['integration_id'] : null,
                'description' => $validated['description'] ?? null,
            ]);

            DB::table('audit_logs')->insert([
                'user_id' => $request->user()?->id,
                'action' => 'event_source.created',
                'entity_type' => 'event_sources',
                'entity_id' => $record->id,
                'old_values' => null,
                'new_values' => json_encode([
                    'name' => $record->name,
                    'source_type' => $record->source_type,
                    'integration_id' => $record->integration_id,
                ]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            return $record;
        });

        return redirect()
            ->route('integrations.sources.show', $source->id)
            ->with('success', "Event source '{$source->name}' created.");
    }

    public function update(Request $request, EventSource $source): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'source_type' => ['required', 'in:url_scanner,virustotal,manual'],
            'integration_id' => ['nullable', 'exists:integrations,id'],
            'description' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($source, $validated, $request): void {
            $oldValues = $source->only(['name', 'source_type', 'integration_id', 'description']);

            $source->update([
                'name' => $validated['name'],
                'source_type' => $validated['source_type'],
                'integration_id' => ! empty($validated['integration_id']) ? (int) $validated['integration_id'] : null,
                'description' => $validated['description'] ?? null,
            ]);

            DB::table('audit_logs')->insert([
                'user_id' => $request->user()?->id,
                'action' => 'event_source.updated',
                'entity_type' => 'event_sources',
                'entity_id' => $source->id,
                'old_values' => json_encode($oldValues),
                'new_values' => json_encode($source->only(['name', 'source_type', 'integration_id', 'description'])),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        return redirect()
            ->route('integrations.sources.show', $source->id)
            ->with('success', "Event source '{$source->name}' updated.");
    }
}
