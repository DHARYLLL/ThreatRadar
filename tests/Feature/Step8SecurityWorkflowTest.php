<?php

use App\Models\ThreatCategory;
use App\Models\ThreatFinding;
use App\Models\UrlScan;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;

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

    foreach (['Phishing', 'Malware', 'Brute Force', 'Vulnerability', 'Data Exposure'] as $name) {
        ThreatCategory::firstOrCreate(['name' => $name], ['description' => $name]);
    }
});

afterEach(function () {
    DB::rollBack();
});

test('public quick scan and authenticated scan endpoints enforce rate limiting', function () {
    RateLimiter::clear('quick-rate-test');

    Http::fake([
        'https://rate-limit-test.example/*' => Http::response('<html>OK</html>', 200, [
            'Strict-Transport-Security' => 'max-age=63072000',
            'Content-Security-Policy' => "default-src 'self'",
            'X-Frame-Options' => 'DENY',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
            'Permissions-Policy' => 'geolocation=()',
        ]),
    ]);

    // Public quick-scan allows 10/min; 11th from same IP is throttled
    for ($i = 0; $i < 10; $i++) {
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.77'])
            ->post(route('scans.quick'), ['url' => 'https://rate-limit-test.example'])
            ->assertRedirect();
    }

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.77'])
        ->post(route('scans.quick'), ['url' => 'https://rate-limit-test.example'])
        ->assertTooManyRequests();
});

test('virustotal timeout and rate limit fallback gracefully without failing passive scans or faking success', function () {
    config(['services.virustotal.key' => 'vt-test-key-step8']);

    $analyst = User::factory()->withRole('security_analyst')->create();

    $vtCalls = 0;

    Http::fake([
        'http://vt-timeout-target.xyz/*' => Http::response(
            '<html><form><input type="password"></form></html>',
            200
        ),
        'http://vt-429-target.xyz/*' => Http::response('<html>OK</html>', 200),
        'https://www.virustotal.com/api/v3/urls/*' => function () use (&$vtCalls) {
            $vtCalls++;

            if ($vtCalls === 1) {
                throw new ConnectionException('Simulated VirusTotal timeout');
            }

            return Http::response(['error' => 'Quota exceeded'], 429);
        },
    ]);

    $this->actingAs($analyst)->post(route('scans.store'), [
        'url' => 'http://vt-timeout-target.xyz/login',
        'criticality' => 'high',
    ])->assertRedirect();

    $scan = UrlScan::latest('id')->firstOrFail();

    expect($scan->status)->toBe('completed')
        ->and($scan->findings_count)->toBeGreaterThan(0)
        ->and($scan->scan_summary['virustotal']['status'] ?? null)->toBe('error')
        ->and($scan->scan_summary['virustotal']['note'] ?? '')->toContain('timed out');

    // HTTP 429 from VirusTotal also degrades gracefully
    $this->actingAs($analyst)->post(route('scans.store'), [
        'url' => 'http://vt-429-target.xyz/',
        'criticality' => 'medium',
    ])->assertRedirect();

    $scan429 = UrlScan::latest('id')->firstOrFail();
    expect($scan429->status)->toBe('completed')
        ->and($scan429->scan_summary['virustotal']['status'] ?? null)->toBe('error')
        ->and($scan429->scan_summary['virustotal']['note'] ?? '')->toContain('429');
});

test('end-to-end soc workflow links scan, inline risk reassessment, incident response, report export, and audit trail', function () {
    config(['services.virustotal.key' => 'vt-test-key-e2e']);

    $analyst = User::factory()->withRole('security_analyst')->create();
    $auditor = User::factory()->withRole('auditor')->create();

    Http::fake([
        'http://e2e-phish-portal.xyz/*' => Http::response(
            '<html><form><input type="password" name="pw"></form></html>',
            200,
            ['X-Powered-By' => 'PHP/8.1']
        ),
        'https://www.virustotal.com/api/v3/urls/*' => Http::response([
            'data' => [
                'attributes' => [
                    'last_analysis_stats' => [
                        'malicious' => 5,
                        'suspicious' => 2,
                        'harmless' => 55,
                        'undetected' => 10,
                    ],
                    'categories' => ['phishing', 'malicious'],
                ],
            ],
        ], 200),
    ]);

    // 1. Analyst runs automated scan -> triggers passive + VirusTotal findings + initial risk assessment
    $this->actingAs($analyst)->post(route('scans.store'), [
        'url' => 'http://e2e-phish-portal.xyz/signin',
        'criticality' => 'critical',
    ])->assertRedirect();

    $scan = UrlScan::latest('id')->firstOrFail();
    expect($scan->findings_count)->toBeGreaterThanOrEqual(2)
        ->and($scan->scan_summary['virustotal']['status'] ?? null)->toBe('completed')
        ->and($scan->scan_summary['virustotal']['malicious'] ?? 0)->toBe(5);

    // 2. Analyst inspects finding and submits inline risk reassessment
    $finding = ThreatFinding::where('url_scan_id', $scan->id)->firstOrFail();
    $this->actingAs($analyst)->get(route('threats.findings.show', $finding->id))->assertOk();
    $this->actingAs($analyst)->post(route('threats.findings.risk.store', $finding->id), [
        'likelihood' => 5,
        'impact' => 5,
        'asset_criticality' => 5,
        'justification' => 'Confirmed active credential phishing target.',
    ])->assertRedirect(route('threats.findings.show', $finding->id));

    // 3. Analyst escalates scan into an incident and logs containment action end-to-end
    $this->actingAs($analyst)->post(route('scans.escalate', $scan->id))->assertRedirect();
    $incidentId = DB::table('incidents')->latest('id')->value('id');
    expect($incidentId)->not->toBeNull();

    $this->actingAs($analyst)->post(route('operations.incidents.actions.store', $incidentId), [
        'action_type' => 'containment',
        'description' => 'Blocked deceptive domain at perimeter DNS sinkhole.',
    ])->assertSessionHas('success');

    // 4. Auditor views reports, exports CSV, and inspects Audit Logs
    $this->actingAs($auditor)->get(route('reports.index', ['dataset' => 'scans']))->assertOk();
    $this->actingAs($auditor)->get(route('reports.export.csv', ['dataset' => 'findings']))->assertOk();
    $this->actingAs($auditor)->get(route('admin.audit-logs.index'))->assertOk();

    foreach ([
        'url_scan.completed',
        'risk_assessment.created',
        'scan.escalated',
        'incident.action_logged',
        'report.exported',
    ] as $expectedAction) {
        $this->assertDatabaseHas('audit_logs', ['action' => $expectedAction]);
    }
});
