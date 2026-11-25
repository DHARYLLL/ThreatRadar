<?php

use App\Models\Role;
use App\Models\ThreatCategory;
use App\Models\ThreatFinding;
use App\Models\UrlScan;
use App\Models\User;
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

test('authorized users can view live filtered reports across datasets while unauthorized roles receive 403', function () {
    $manager = User::factory()->withRole('manager')->create();
    $noReportUser = User::factory()->create();

    $category = ThreatCategory::firstOrCreate(['name' => 'Phishing'], ['description' => 'Phishing']);

    $scan = UrlScan::create([
        'submitted_by_user_id' => $manager->id,
        'submitted_url' => 'https://report-target.example.test',
        'normalized_url' => 'https://report-target.example.test/',
        'domain' => 'report-target.example.test',
        'status' => 'completed',
        'verdict' => 'critical',
        'risk_score' => 88.5,
        'findings_count' => 1,
        'completed_at' => now(),
    ]);

    ThreatFinding::create([
        'url_scan_id' => $scan->id,
        'threat_category_id' => $category->id,
        'created_by' => $manager->id,
        'title' => '=CMD|Report Formula Injection Guard Check',
        'description' => 'Testing reporting dataset and CSV safety',
        'severity' => 'critical',
        'status' => 'new',
        'detected_at' => now(),
    ]);

    DB::table('incidents')->insert([
        'incident_number' => 'INC-RPT-'.uniqid(),
        'created_by' => $manager->id,
        'title' => 'Resolved Report Incident',
        'description' => 'Resolved in 4 hours',
        'severity' => 'high',
        'status' => 'resolved',
        'detected_at' => now()->subHours(4),
        'resolved_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // User without reports.view gets 403
    $this->actingAs($noReportUser)->get(route('reports.index'))->assertForbidden();

    // Manager views Overview & each dataset tab
    $this->actingAs($manager)->get(route('reports.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('reports/Index')
            ->where('filters.dataset', 'overview')
            ->where('overview.kpis.total_scans', fn ($val): bool => $val >= 1)
            ->where('overview.kpis.mttr_hours', fn ($val): bool => $val !== null)
        );

    foreach (['scans', 'findings', 'incidents', 'assets'] as $dataset) {
        $this->actingAs($manager)->get(route('reports.index', ['dataset' => $dataset]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('reports/Index')
                ->where('filters.dataset', $dataset)
            );
    }
});

test('authorized users can export sanitized CSV and PDF reports with audit logging while lacking reports.export returns 403', function () {
    $analyst = User::factory()->withRole('security_analyst')->create();
    $category = ThreatCategory::firstOrCreate(['name' => 'Phishing'], ['description' => 'Phishing']);

    ThreatFinding::create([
        'threat_category_id' => $category->id,
        'created_by' => $analyst->id,
        'title' => '=HYPERLINK("http://evil.local","Payload")',
        'description' => 'Formula neutralization check',
        'severity' => 'high',
        'status' => 'new',
        'detected_at' => now(),
    ]);

    // CSV download
    $csvResponse = $this->actingAs($analyst)->get(route('reports.export.csv', [
        'dataset' => 'findings',
        'severity' => 'high',
    ]));

    $csvResponse->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');

    $csvBody = $csvResponse->streamedContent();
    expect($csvBody)->toContain('Finding #')
        ->and($csvBody)->toContain("'=HYPERLINK");

    // PDF download via DomPDF
    $pdfResponse = $this->actingAs($analyst)->get(route('reports.export.pdf', [
        'dataset' => 'findings',
    ]));

    $pdfResponse->assertOk()
        ->assertHeader('content-type', 'application/pdf');
    expect(str_starts_with((string) $pdfResponse->getContent(), '%PDF-'))->toBeTrue();

    // Both exports logged to audit_logs
    expect(DB::table('audit_logs')->where('action', 'report.exported')->count())->toBeGreaterThanOrEqual(2);

    // Custom role with reports.view ONLY cannot export CSV or PDF
    $viewOnlyRole = Role::create([
        'name' => 'report_viewer_'.uniqid(),
        'description' => 'View only without export',
        'is_system_role' => false,
    ]);
    $viewPermId = DB::table('permissions')->where('name', 'reports.view')->value('id');
    $viewOnlyRole->permissions()->sync([$viewPermId]);

    $viewer = User::factory()->withRole($viewOnlyRole->name)->create();
    $this->actingAs($viewer)->get(route('reports.index'))->assertOk();
    $this->actingAs($viewer)->get(route('reports.export.csv'))->assertForbidden();
    $this->actingAs($viewer)->get(route('reports.export.pdf'))->assertForbidden();
});
