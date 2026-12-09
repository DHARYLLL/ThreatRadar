<?php

use App\Models\Asset;
use App\Models\ThreatCategory;
use App\Models\ThreatFinding;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    config([
        'database.default' => 'pgsql',
        'database.connections.pgsql.database' => 'IT23',
    ]);
    DB::purge('pgsql');
    DB::beginTransaction();

    $this->seed([
        RoleSeeder::class,
        PermissionSeeder::class,
        RolePermissionSeeder::class,
    ]);
});

afterEach(function () {
    DB::rollBack();
});

test('security analyst can declare incidents, update status, log actions, and manage responder assignments', function () {
    $analyst = User::factory()->withRole('security_analyst')->create();
    $secondAnalyst = User::factory()->withRole('security_analyst')->create();
    $category = ThreatCategory::firstOrCreate(['name' => 'Phishing'], ['description' => 'Phishing']);
    $finding = ThreatFinding::create([
        'threat_category_id' => $category->id,
        'created_by' => $analyst->id,
        'title' => 'Credential phishing portal detected',
        'description' => 'Phishing login form detected',
        'severity' => 'high',
        'status' => 'new',
        'detected_at' => now(),
    ]);

    $this->actingAs($analyst)->post(route('operations.incidents.store'), [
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
    $this->actingAs($analyst)->post(route('operations.incidents.actions.store', $incidentId), [
        'action_type' => 'containment',
        'description' => 'Blocked malicious domain at DNS firewall.',
    ])->assertSessionHas('success');

    // Assign responder & reject duplicate active assignment
    $this->actingAs($analyst)->post(route('operations.incidents.assignments.store', $incidentId), [
        'user_id' => $secondAnalyst->id,
    ])->assertSessionHas('success');

    $this->actingAs($analyst)->post(route('operations.incidents.assignments.store', $incidentId), [
        'user_id' => $secondAnalyst->id,
    ])->assertSessionHas('error');

    $assignmentId = DB::table('incident_assignments')
        ->where('incident_id', $incidentId)
        ->where('user_id', $secondAnalyst->id)
        ->whereNull('unassigned_at')
        ->value('id');

    $this->actingAs($analyst)->post(route('operations.incidents.assignments.unassign', [$incidentId, $assignmentId]))
        ->assertSessionHas('success');

    // Transition to resolved
    $this->actingAs($analyst)->put(route('operations.incidents.update', $incidentId), [
        'title' => 'Active Phishing Campaign',
        'description' => 'Resolved after takedown',
        'severity' => 'high',
        'status' => 'resolved',
    ])->assertRedirect();

    $incident = DB::table('incidents')->where('id', $incidentId)->first();
    expect($incident->status)->toBe('resolved')
        ->and($incident->resolved_at)->not->toBeNull();
});

test('security analyst can register and update monitored websites without legacy asset type prompts', function () {
    $analyst = User::factory()->withRole('security_analyst')->create();

    $this->actingAs($analyst)->post(route('operations.assets.store'), [
        'name' => 'Public Portal',
        'url' => 'https://portal.example.com',
        'hostname' => 'portal.example.com',
        'ip_address' => '93.184.216.34',
        'criticality' => 'high',
        'status' => 'active',
    ])->assertRedirect();

    $asset = Asset::latest('id')->firstOrFail();
    expect($asset->hostname)->toBe('portal.example.com')
        ->and($asset->url)->toBe('https://portal.example.com')
        ->and($asset->asset_type_id)->not->toBeNull();

    $this->actingAs($analyst)->put(route('operations.assets.update', $asset->id), [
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

test('automated scans generate findings and support inline historical risk reassessment while retired modules return 404', function () {
    $user = User::factory()->withRole('security_analyst')->create();
    foreach (['Phishing', 'Malware', 'Brute Force', 'Vulnerability', 'Data Exposure'] as $name) {
        ThreatCategory::firstOrCreate(['name' => $name], ['description' => $name]);
    }

    // Manual finding creation and retired SIEM endpoints are disabled
    $this->actingAs($user)->get('/threats/findings/create')->assertNotFound();
    $this->actingAs($user)->get('/threats/events')->assertNotFound();
    $this->actingAs($user)->get('/threats/correlation')->assertNotFound();
    $this->actingAs($user)->get('/threats/risk')->assertNotFound();
    $this->actingAs($user)->get('/integrations')->assertNotFound();
    $this->actingAs($user)->get('/integrations/sources')->assertNotFound();
    $this->actingAs($user)->get('/operations/assets/types')->assertNotFound();

    expect(Schema::hasTable('integrations'))->toBeFalse()
        ->and(Schema::hasTable('correlation_groups'))->toBeFalse()
        ->and(Schema::hasTable('correlation_findings'))->toBeFalse();

    Http::fake([
        'http://inline-risk-target.xyz/*' => Http::response(
            '<html><body><form><input type="password" name="pw"></form></body></html>',
            200,
            ['X-Powered-By' => 'PHP/8.1']
        ),
    ]);

    $this->actingAs($user)->post(route('scans.store'), [
        'url' => 'http://inline-risk-target.xyz/login',
        'criticality' => 'high',
    ])->assertRedirect();

    $findings = ThreatFinding::query()->orderBy('id')->get();
    expect($findings->count())->toBeGreaterThanOrEqual(2);
    $finding1 = $findings[0];
    $finding2 = $findings[1];

    $findingAsset1 = DB::table('finding_assets')->where('finding_id', $finding1->id)->value('id');
    $findingAsset2 = DB::table('finding_assets')->where('finding_id', $finding2->id)->value('id');

    // Inline risk reassessment: mismatched finding_asset_id must be rejected
    $this->actingAs($user)->post(route('threats.findings.risk.store', $finding1->id), [
        'finding_asset_id' => $findingAsset2,
        'likelihood' => 4,
        'impact' => 5,
        'asset_criticality' => 4,
    ])->assertSessionHasErrors('finding_asset_id');

    // Inline risk reassessment: valid calculation R = (0.4*4 + 0.4*5 + 0.2*4)*20 = 88.00 (critical)
    $this->actingAs($user)->post(route('threats.findings.risk.store', $finding1->id), [
        'finding_asset_id' => $findingAsset1,
        'likelihood' => 4,
        'impact' => 5,
        'asset_criticality' => 4,
        'justification' => 'Analyst reassessment after confirming high-value login portal.',
    ])->assertRedirect(route('threats.findings.show', $finding1->id));

    $this->assertDatabaseHas('risk_assessments', [
        'finding_id' => $finding1->id,
        'finding_asset_id' => $findingAsset1,
        'risk_score' => 88.00,
        'risk_level' => 'critical',
    ]);
});
