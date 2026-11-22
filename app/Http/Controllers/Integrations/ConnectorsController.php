<?php

namespace App\Http\Controllers\Integrations;

use App\Http\Controllers\Controller;
use App\Models\Integration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

class ConnectorsController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'provider' => ['required', 'in:virustotal'],
            'status' => ['required', 'in:active,inactive,error'],
            'base_url' => ['nullable', 'url', 'max:2048'],
            'configuration_json' => ['nullable', 'string'],
            'credentials' => ['nullable', 'string', 'max:4096'],
        ]);

        $config = $this->parseConfiguration(
            $validated['configuration_json'] ?? null,
            $validated['base_url'] ?? null
        );

        $encryptedCredentials = ! empty(trim((string) ($validated['credentials'] ?? '')))
            ? Crypt::encryptString(trim((string) $validated['credentials']))
            : null;

        $integration = DB::transaction(function () use ($validated, $config, $encryptedCredentials, $request): Integration {
            $record = Integration::create([
                'name' => $validated['name'],
                'provider' => $validated['provider'],
                'status' => $validated['status'],
                'configuration' => $config,
                'credentials' => $encryptedCredentials,
            ]);

            DB::table('audit_logs')->insert([
                'user_id' => $request->user()?->id,
                'action' => 'integration.created',
                'entity_type' => 'integrations',
                'entity_id' => $record->id,
                'old_values' => null,
                'new_values' => json_encode([
                    'name' => $record->name,
                    'provider' => $record->provider,
                    'status' => $record->status,
                    'has_credentials' => $encryptedCredentials !== null,
                ]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            return $record;
        });

        return redirect()
            ->route('integrations.show', $integration->id)
            ->with('success', "Integration '{$integration->name}' created.");
    }

    public function update(Request $request, Integration $integration): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'provider' => ['required', 'in:virustotal'],
            'status' => ['required', 'in:active,inactive,error'],
            'configuration_json' => ['nullable', 'string'],
            'credentials' => ['nullable', 'string', 'max:4096'],
        ]);

        $config = $this->parseConfiguration($validated['configuration_json'] ?? null);

        $newCredentials = trim((string) ($validated['credentials'] ?? ''));

        DB::transaction(function () use ($integration, $validated, $config, $newCredentials, $request): void {
            $oldValues = [
                'name' => $integration->name,
                'provider' => $integration->provider,
                'status' => $integration->status,
            ];

            $payload = [
                'name' => $validated['name'],
                'provider' => $validated['provider'],
                'status' => $validated['status'],
                'configuration' => $config,
            ];

            if ($newCredentials !== '') {
                $payload['credentials'] = Crypt::encryptString($newCredentials);
            }

            $integration->update($payload);

            DB::table('audit_logs')->insert([
                'user_id' => $request->user()?->id,
                'action' => 'integration.updated',
                'entity_type' => 'integrations',
                'entity_id' => $integration->id,
                'old_values' => json_encode($oldValues),
                'new_values' => json_encode([
                    'name' => $integration->name,
                    'provider' => $integration->provider,
                    'status' => $integration->status,
                    'credentials_rotated' => $newCredentials !== '',
                ]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        return redirect()
            ->route('integrations.show', $integration->id)
            ->with('success', "Integration '{$integration->name}' updated.");
    }

    public function testConnection(Request $request, Integration $integration): RedirectResponse
    {
        if (! $integration->credentials) {
            $integration->update(['status' => 'error']);

            return back()->with('error', 'No API key is stored for this connector. Add a VirusTotal API key first.');
        }

        try {
            $apiKey = Crypt::decryptString($integration->credentials);
        } catch (Throwable) {
            $apiKey = $integration->credentials;
        }

        $baseUrl = rtrim((string) ($integration->configuration['base_url'] ?? 'https://www.virustotal.com/api/v3'), '/');
        $timeout = (int) ($integration->configuration['timeout_seconds'] ?? 8);

        try {
            $response = Http::timeout(max(3, min($timeout, 15)))
                ->withHeaders([
                    'x-apikey' => $apiKey,
                    'Accept' => 'application/json',
                ])
                ->get("{$baseUrl}/domains/example.com");

            if ($response->successful()) {
                $integration->update([
                    'status' => 'active',
                    'last_connected_at' => now(),
                ]);

                DB::table('audit_logs')->insert([
                    'user_id' => $request->user()?->id,
                    'action' => 'integration.connection_tested',
                    'entity_type' => 'integrations',
                    'entity_id' => $integration->id,
                    'old_values' => null,
                    'new_values' => json_encode(['result' => 'success', 'http_status' => $response->status()]),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'created_at' => now(),
                ]);

                return back()->with('success', 'VirusTotal API connection verified successfully.');
            }

            $integration->update(['status' => 'error']);

            return back()->with('error', "VirusTotal API rejected the request (HTTP {$response->status()}). Verify your API key.");
        } catch (Throwable) {
            $integration->update(['status' => 'error']);

            return back()->with('error', 'Unable to reach the VirusTotal API endpoint. Check network connectivity or timeout settings.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function parseConfiguration(?string $json, ?string $baseUrl = null): array
    {
        $decoded = [];
        if ($json !== null && trim($json) !== '') {
            $parsed = json_decode($json, true);
            if (is_array($parsed)) {
                $decoded = $parsed;
            }
        }

        if ($baseUrl !== null && trim($baseUrl) !== '') {
            $decoded['base_url'] = trim($baseUrl);
        }

        return $decoded;
    }
}
