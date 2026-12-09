<?php

use App\Models\AuditLog;
use App\Models\ThreatCategory;
use App\Models\ThreatFinding;
use App\Models\UrlScan;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\DB;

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

test('audit logger redacts sensitive keys before persisting jsonb payloads', function () {
    $actor = User::factory()->withRole('administrator')->create();
    $logger = app(AuditLogger::class);

    $logger->record(
        action: 'user.credentials_tested',
        entityType: 'users',
        entityId: $actor->id,
        oldValues: ['password' => 'old-secret', 'name' => 'Old Name'],
        newValues: ['credentials' => 'secret-token-123', 'name' => 'New Name'],
        userId: $actor->id,
    );

    $log = AuditLog::latest('id')->firstOrFail();

    expect($log->old_values['password'])->toBe('[REDACTED]')
        ->and($log->old_values['name'])->toBe('Old Name')
        ->and($log->new_values['credentials'])->toBe('[REDACTED]')
        ->and($log->new_values['name'])->toBe('New Name');
});

test('authorized roles can inspect audit logs and diff entries while security_analyst receives 403', function () {
    $admin = User::factory()->withRole('administrator')->create();
    $auditor = User::factory()->withRole('auditor')->create();
    $analyst = User::factory()->withRole('security_analyst')->create();

    $log = AuditLog::create([
        'user_id' => $admin->id,
        'action' => 'finding.updated',
        'entity_type' => 'threat_findings',
        'entity_id' => 999999,
        'old_values' => ['status' => 'new', 'severity' => 'medium'],
        'new_values' => ['status' => 'confirmed', 'severity' => 'high'],
        'ip_address' => '203.0.113.10',
        'created_at' => now(),
    ]);

    // security_analyst lacks audit.view for clean governance separation
    $this->actingAs($analyst)->get(route('admin.audit-logs.index'))->assertForbidden();
    $this->actingAs($analyst)->get(route('admin.audit-logs.show', $log->id))->assertForbidden();

    // administrator and auditor hold audit.view
    $this->actingAs($auditor)->get(route('admin.audit-logs.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.audit-logs.index', [
        'action' => 'finding.updated',
        'entity_type' => 'threat_findings',
        'actor' => (string) $admin->id,
    ]))->assertOk();

    $this->actingAs($admin)->get(route('admin.audit-logs.show', $log->id))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/audit-logs/Show')
            ->where('log.action', 'finding.updated')
            ->has('diffRows', 2)
        );

    // Strictly append-only: no PUT/DELETE routes exist
    $this->actingAs($admin)->delete('/admin/audit-logs/'.$log->id)->assertMethodNotAllowed();
});

test('findings update, inline risk reassessment, scan escalation, and auth events write audit logs', function () {
    $analyst = User::factory()->withRole('security_analyst')->create();
    $category = ThreatCategory::firstOrCreate(['name' => 'Phishing'], ['description' => 'Phishing']);

    $finding = ThreatFinding::create([
        'threat_category_id' => $category->id,
        'created_by' => $analyst->id,
        'title' => 'Initial Phishing Finding',
        'description' => 'Suspected deceptive login page',
        'severity' => 'medium',
        'status' => 'new',
        'detected_at' => now(),
    ]);

    // 1. Triage update writes finding.updated
    $this->actingAs($analyst)->put(route('threats.findings.update', $finding->id), [
        'title' => 'Confirmed Phishing Finding',
        'description' => 'Confirmed deceptive login page',
        'threat_category_id' => $category->id,
        'severity' => 'high',
        'status' => 'confirmed',
    ])->assertRedirect();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'finding.updated',
        'entity_type' => 'threat_findings',
        'entity_id' => $finding->id,
        'user_id' => $analyst->id,
    ]);

    // 2. Inline risk reassessment writes risk_assessment.created
    $this->actingAs($analyst)->post(route('threats.findings.risk.store', $finding->id), [
        'likelihood' => 4,
        'impact' => 5,
        'asset_criticality' => 4,
        'justification' => 'Confirmed credential harvesting form.',
    ])->assertRedirect();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'risk_assessment.created',
        'entity_type' => 'risk_assessments',
        'user_id' => $analyst->id,
    ]);

    // 3. Scan escalation writes scan.escalated
    $scan = UrlScan::create([
        'submitted_by_user_id' => $analyst->id,
        'submitted_url' => 'https://audit-scan.example.test',
        'normalized_url' => 'https://audit-scan.example.test/',
        'domain' => 'audit-scan.example.test',
        'status' => 'completed',
        'verdict' => 'high',
        'risk_score' => 72.0,
        'findings_count' => 1,
        'completed_at' => now(),
    ]);

    $this->actingAs($analyst)->post(route('scans.escalate', $scan->id))->assertRedirect();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'scan.escalated',
        'entity_type' => 'url_scans',
        'entity_id' => $scan->id,
        'user_id' => $analyst->id,
    ]);

    // 4. Failed login event logs auth.login_failed
    auth()->logout();
    $this->post(route('login.store'), [
        'email' => $analyst->email,
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'auth.login_failed',
        'entity_type' => 'users',
    ]);
});
