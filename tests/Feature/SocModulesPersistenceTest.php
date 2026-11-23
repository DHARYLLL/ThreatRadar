<?php

use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Integration;
use App\Models\ThreatCategory;
use App\Models\ThreatFinding;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'database.default' => 'pgsql',
        'database.connections.pgsql.database' => 'IT23',
    ]);
    DB::purge('pgsql');
    DB::beginTransaction();
});

afterEach(function () {
    DB::rollBack();
});

test('authenticated user can create, update without wiping secret, and live-test VirusTotal integration', function () {
    $user = User::factory()->withRole('administrator')->create();

    $this->actingAs($user)->post(route('integrations.store'), [
        'name' => 'Primary VirusTotal',
        'provider' => 'virustotal',
        'status' => 'inactive',
        'base_url' => 'https://www.virustotal.com/api/v3',
        'configuration_json' => '{"timeout_seconds": 8}',
        'credentials' => 'secret-vt-key-123',
    ])->assertRedirect();

    $integration = Integration::latest('id')->firstOrFail();
    expect($integration->credentials)->not->toBe('secret-vt-key-123')
        ->and(Crypt::decryptString($integration->credentials))->toBe('secret-vt-key-123');

    // Updating without credentials keeps existing encrypted credentials untouched
    $this->actingAs($user)->put(route('integrations.update', $integration->id), [
        'name' => 'Primary VirusTotal Renamed',
        'provider' => 'virustotal',
        'status' => 'inactive',
        'configuration_json' => '{"timeout_seconds": 10}',
        'credentials' => '',
    ])->assertRedirect();

    $integration->refresh();
    expect($integration->name)->toBe('Primary VirusTotal Renamed')
        ->and(Crypt::decryptString($integration->credentials))->toBe('secret-vt-key-123');

    Http::fake([
        'https://www.virustotal.com/api/v3/*' => Http::sequence()
            ->push(['error' => 'Unauthorized'], 401)
            ->push(['data' => ['id' => 'example.com']], 200),
    ]);

    // Live connection test: failure sets status=error and does not set last_connected_at
    $this->actingAs($user)->post(route('integrations.test', $integration->id))
        ->assertSessionHas('error');

    $integration->refresh();
    expect($integration->status)->toBe('error')
        ->and($integration->last_connected_at)->toBeNull();

    // Live connection test: success activates connector and sets last_connected_at
    $this->actingAs($user)->post(route('integrations.test', $integration->id))
        ->assertSessionHas('success');

    $integration->refresh();
    expect($integration->status)->toBe('active')
        ->and($integration->last_connected_at)->not->toBeNull();
});

test('authenticated user can create and update event sources', function () {
    $user = User::factory()->withRole('administrator')->create();

    $this->actingAs($user)->post(route('integrations.sources.store'), [
        'name' => 'Custom Threat Feed',
        'source_type' => 'manual',
        'description' => 'Analyst manual feed',
    ])->assertRedirect();

    $sourceId = DB::table('event_sources')->where('name', 'Custom Threat Feed')->value('id');
    expect($sourceId)->not->toBeNull();

    $this->actingAs($user)->put(route('integrations.sources.update', $sourceId), [
        'name' => 'Updated Threat Feed',
        'source_type' => 'virustotal',
        'description' => 'Updated feed description',
    ])->assertRedirect();

    $this->assertDatabaseHas('event_sources', [
        'id' => $sourceId,
        'name' => 'Updated Threat Feed',
        'source_type' => 'virustotal',
    ]);
});

test('authenticated user can declare incidents, update status, log actions, and manage responder assignments', function () {
    $user = User::factory()->withRole('administrator')->create();
    $responder = User::factory()->withRole('incident_responder')->create();
    $category = ThreatCategory::firstOrCreate(['name' => 'Phishing'], ['description' => 'Phishing']);
    $finding = ThreatFinding::create([
        'threat_category_id' => $category->id,
        'created_by' => $user->id,
        'title' => 'Credential phishing portal detected',
        'description' => 'Phishing login form detected',
        'severity' => 'high',
        'status' => 'new',
        'detected_at' => now(),
    ]);

    $this->actingAs($user)->post(route('operations.incidents.store'), [
        'title' => 'Active Phishing Campaign',
        'description' => 'Investigating suspicious phishing portal',
        'severity' => 'high',
        'status' => 'open',
        'finding_ids' => [$finding->id],
    ])->assertRedirect();

    $incidentId = DB::table('incidents')->where('title', 'Active Phishing Campaign')->value('id');
    expect($incidentId)->not->toBeNull();

    $this->assertDatabaseHas('incident_findings', [
        'incident_id' => $incidentId,
        'finding_id' => $finding->id,
    ]);

    // Log response action
    $this->actingAs($user)->post(route('operations.incidents.actions.store', $incidentId), [
        'action_type' => 'containment',
        'description' => 'Blocked malicious domain at DNS firewall.',
    ])->assertSessionHas('success');

    // Assign responder & reject duplicate active assignment
    $this->actingAs($user)->post(route('operations.incidents.assignments.store', $incidentId), [
        'user_id' => $responder->id,
    ])->assertSessionHas('success');

    $this->actingAs($user)->post(route('operations.incidents.assignments.store', $incidentId), [
        'user_id' => $responder->id,
    ])->assertSessionHas('error');

    $assignmentId = DB::table('incident_assignments')
        ->where('incident_id', $incidentId)
        ->where('user_id', $responder->id)
        ->whereNull('unassigned_at')
        ->value('id');

    $this->actingAs($user)->post(route('operations.incidents.assignments.unassign', [$incidentId, $assignmentId]))
        ->assertSessionHas('success');

    // Transition to resolved
    $this->actingAs($user)->put(route('operations.incidents.update', $incidentId), [
        'title' => 'Active Phishing Campaign',
        'description' => 'Resolved after takedown',
        'severity' => 'high',
        'status' => 'resolved',
    ])->assertRedirect();

    $incident = DB::table('incidents')->where('id', $incidentId)->first();
    expect($incident->status)->toBe('resolved')
        ->and($incident->resolved_at)->not->toBeNull();
});

test('authenticated user can manage asset types and assets', function () {
    $user = User::factory()->withRole('administrator')->create();

    $this->actingAs($user)->post(route('operations.assets.types.store'), [
        'name' => 'Edge Portal '.uniqid(),
        'description' => 'Public edge portal',
    ])->assertSessionHas('success');

    $type = AssetType::latest('id')->firstOrFail();

    $this->actingAs($user)->post(route('operations.assets.store'), [
        'asset_type_id' => $type->id,
        'name' => 'Public Portal',
        'url' => 'https://portal.example.com',
        'hostname' => 'portal.example.com',
        'ip_address' => '93.184.216.34',
        'criticality' => 'high',
        'status' => 'active',
    ])->assertRedirect();

    $asset = Asset::latest('id')->firstOrFail();
    expect($asset->hostname)->toBe('portal.example.com')
        ->and($asset->url)->toBe('https://portal.example.com');

    $this->actingAs($user)->put(route('operations.assets.update', $asset->id), [
        'asset_type_id' => $type->id,
        'name' => 'Public Portal Updated',
        'url' => 'https://portal.example.com',
        'hostname' => 'portal.example.com',
        'ip_address' => '93.184.216.34',
        'criticality' => 'critical',
        'status' => 'active',
    ])->assertRedirect();

    $asset->refresh();
    expect($asset->name)->toBe('Public Portal Updated')
        ->and($asset->criticality)->toBe('critical');
});

test('automated scans propose correlation groups for analyst review and support historical risk reassessment', function () {
    $user = User::factory()->withRole('security_analyst')->create();
    foreach (['Phishing', 'Malware', 'Brute Force', 'Vulnerability', 'Data Exposure'] as $name) {
        ThreatCategory::firstOrCreate(['name' => $name], ['description' => $name]);
    }

    // Manual creation endpoints for findings and correlation groups are disabled
    $this->actingAs($user)->get('/threats/findings/create')->assertNotFound();
    $this->actingAs($user)->get('/threats/correlation/create')->assertNotFound();

    Http::fake([
        'http://correlated-target.xyz/*' => Http::response(
            '<html><body><form><input type="password" name="pw"></form></body></html>',
            200,
            ['X-Powered-By' => 'PHP/8.1']
        ),
    ]);

    // Automated scan produces multiple findings and auto-proposes a correlation group
    $this->actingAs($user)->post(route('scans.store'), [
        'url' => 'http://correlated-target.xyz/login',
        'criticality' => 'high',
    ])->assertRedirect();

    $groupId = DB::table('correlation_groups')
        ->where('name', 'Correlated Website Threats: correlated-target.xyz')
        ->value('id');
    expect($groupId)->not->toBeNull();

    // Analyst reviews the auto-proposed correlation group
    $this->actingAs($user)->patch(route('threats.correlation.review', $groupId), [
        'status' => 'confirmed',
    ])->assertSessionHas('success');

    $this->assertDatabaseHas('correlation_groups', [
        'id' => $groupId,
        'status' => 'confirmed',
        'reviewed_by' => $user->id,
    ]);

    $findings = ThreatFinding::query()->orderBy('id')->get();
    expect($findings->count())->toBeGreaterThanOrEqual(2);
    $finding1 = $findings[0];
    $finding2 = $findings[1];

    // Analyst can detach and re-attach a scan finding on an auto-proposed correlation group
    $this->actingAs($user)->delete(route('threats.correlation.findings.detach', [$groupId, $finding2->id]))
        ->assertSessionHas('success');

    $this->actingAs($user)->post(route('threats.correlation.findings.attach', $groupId), [
        'finding_id' => $finding2->id,
        'correlation_reason' => 'Confirmed related finding on same host',
    ])->assertSessionHas('success');

    $findingAsset1 = DB::table('finding_assets')->where('finding_id', $finding1->id)->value('id');
    $findingAsset2 = DB::table('finding_assets')->where('finding_id', $finding2->id)->value('id');

    // Risk reassessment: mismatched finding_asset_id must be rejected
    $this->actingAs($user)->post(route('threats.risk.store'), [
        'finding_id' => $finding1->id,
        'finding_asset_id' => $findingAsset2,
        'likelihood' => 4,
        'impact' => 5,
        'asset_criticality' => 4,
    ])->assertSessionHasErrors('finding_asset_id');

    // Risk reassessment: valid calculation R = (0.4*4 + 0.4*5 + 0.2*4)*20 = 88.00 (critical)
    $this->actingAs($user)->post(route('threats.risk.store'), [
        'finding_id' => $finding1->id,
        'finding_asset_id' => $findingAsset1,
        'likelihood' => 4,
        'impact' => 5,
        'asset_criticality' => 4,
        'justification' => 'Analyst reassessment after confirming high-value login portal.',
    ])->assertRedirect();

    $this->assertDatabaseHas('risk_assessments', [
        'finding_id' => $finding1->id,
        'finding_asset_id' => $findingAsset1,
        'risk_score' => 88.00,
        'risk_level' => 'critical',
    ]);
});
