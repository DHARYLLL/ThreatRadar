<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AssetsController extends Controller
{
    public function update(Request $request, Asset $asset): RedirectResponse
    {
        $validated = $request->validate([
            'asset_tag' => ['nullable', 'string', 'max:255', Rule::unique('assets', 'asset_tag')->ignore($asset->id)],
            'name' => ['required', 'string', 'max:255'],
            'url' => ['nullable', 'url', 'max:2048'],
            'hostname' => ['nullable', 'string', 'max:255'],
            'ip_address' => ['nullable', 'ip'],
            'owner_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'criticality' => ['required', 'in:critical,high,medium,low'],
            'status' => ['required', 'in:active,inactive,decommissioned'],
            'description' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($asset, $validated, $request): void {
            $oldValues = $asset->only(['asset_tag', 'name', 'url', 'hostname', 'ip_address', 'criticality', 'status']);

            $asset->update([
                'asset_tag' => ! empty($validated['asset_tag']) ? $validated['asset_tag'] : null,
                'name' => $validated['name'],
                'url' => ! empty($validated['url']) ? $validated['url'] : null,
                'hostname' => ! empty($validated['hostname']) ? $validated['hostname'] : null,
                'ip_address' => ! empty($validated['ip_address']) ? $validated['ip_address'] : null,
                'owner_user_id' => ! empty($validated['owner_user_id']) ? (int) $validated['owner_user_id'] : null,
                'criticality' => $validated['criticality'],
                'status' => $validated['status'],
                'description' => $validated['description'] ?? null,
            ]);

            DB::table('audit_logs')->insert([
                'user_id' => $request->user()?->id,
                'action' => 'asset.updated',
                'entity_type' => 'assets',
                'entity_id' => $asset->id,
                'old_values' => json_encode($oldValues),
                'new_values' => json_encode($asset->only(['asset_tag', 'name', 'url', 'hostname', 'ip_address', 'criticality', 'status'])),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        return redirect()
            ->route('operations.assets.show', $asset->id)
            ->with('success', "Monitored website '{$asset->name}' updated.");
    }
}
