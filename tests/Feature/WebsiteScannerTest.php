<?php

use App\Models\Asset;
use App\Models\AssetType;
use App\Models\ThreatCategory;
use App\Models\UrlScan;
use App\Models\User;
use App\Services\Scanner\UrlValidationService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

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
        ThreatCategory::firstOrCreate(
            ['name' => $name],
            ['description' => $name.' category']
        );
    }
});

afterEach(function () {
    DB::rollBack();
});

test('ssrf guard blocks localhost, loopback, private IP ranges, and non-http schemes', function () {
    $validator = app(UrlValidationService::class);

    foreach ([
        'http://localhost/admin',
        'https://127.0.0.1:8080/test',
        'http://192.168.1.10/login',
        'http://10.0.0.5/secret',
        'http://169.254.169.254/latest/meta-data',
        'ftp://example.com/file',
        'http://internal.corp/portal',
    ] as $blockedUrl) {
        expect(fn () => $validator->normalizeAndValidate($blockedUrl, resolveDns: false))
            ->toThrow(InvalidArgumentException::class);
    }
});

test('authenticated user can scan a website url and auto-generate assets, events, findings, and risk assessments', function () {
    Http::fake([
        'http://xn--pple-43d.xyz/*' => Http::response(
            '<html><body><form><input type="password" name="pw"></form></body></html>',
            200,
            ['X-Powered-By' => 'PHP/8.1']
        ),
    ]);

    $user = User::factory()->withRole('security_analyst')->create();

    $response = $this->actingAs($user)->post(route('scans.store'), [
        'url' => 'http://xn--pple-43d.xyz/login',
        'criticality' => 'high',
        'notes' => 'Suspected phishing login page',
    ]);

    $scan = UrlScan::latest('id')->first();

    expect($scan)->not->toBeNull()
        ->and($scan->domain)->toBe('xn--pple-43d.xyz')
        ->and($scan->status)->toBe('completed')
        ->and($scan->findings_count)->toBeGreaterThan(0)
        ->and($scan->risk_score)->toBeGreaterThan(0)
        ->and($scan->asset_id)->not->toBeNull()
        ->and($scan->securityEvents()->count())->toBeGreaterThanOrEqual(1)
        ->and($scan->findings()->count())->toBe($scan->findings_count);

    $response->assertRedirect(route('scans.show', $scan));
});

test('public quick scan returns flash summary for guest visitors and blocks ssrf urls', function () {
    Http::fake([
        'https://example.com/*' => Http::response(
            '<html><body>Hello</body></html>',
            200,
            [
                'Strict-Transport-Security' => 'max-age=63072000',
                'Content-Security-Policy' => "default-src 'self'",
                'X-Frame-Options' => 'DENY',
                'X-Content-Type-Options' => 'nosniff',
                'Referrer-Policy' => 'strict-origin-when-cross-origin',
                'Permissions-Policy' => 'geolocation=()',
            ]
        ),
    ]);

    $this->post(route('scans.quick'), ['url' => 'http://127.0.0.1/admin'])
        ->assertSessionHasErrors('url');

    $this->post(route('scans.quick'), ['url' => 'https://example.com'])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('quick_scan_result', function (array $result): bool {
            return ($result['normalized_url'] ?? null) === 'https://example.com/'
                && array_key_exists('summary', $result)
                && array_key_exists('findings', $result)
                && array_key_exists('http_status_code', $result)
                && array_key_exists('final_url', $result)
                && ! array_key_exists('id', $result);
        });
});

test('authenticated user can escalate a completed url scan into an incident', function () {
    Http::fake([
        'http://phish-login.top/*' => Http::response('<html><input type="password"></html>', 200),
    ]);

    $user = User::factory()->withRole('security_analyst')->create();

    $this->actingAs($user)->post(route('scans.store'), [
        'url' => 'http://phish-login.top/signin',
        'criticality' => 'critical',
    ]);

    $scan = UrlScan::latest('id')->firstOrFail();

    $response = $this->actingAs($user)->post(route('scans.escalate', $scan));

    $response->assertRedirect();
    $this->assertDatabaseHas('incidents', [
        'created_by' => $user->id,
        'status' => 'open',
    ]);
});

test('scanner skips existing asset tags when prior assets were deleted', function () {
    Http::fake([
        'https://gap-collision-check.example/*' => Http::response('<html>OK</html>', 200),
    ]);

    $assetType = AssetType::firstOrCreate(
        ['name' => 'Web Application'],
        ['description' => 'Web applications and portals']
    );

    $nextCountTag = sprintf('WEB-%04d', Asset::count() + 2);
    Asset::create([
        'asset_type_id' => $assetType->id,
        'asset_tag' => $nextCountTag,
        'name' => 'existing-gap-site.example',
        'url' => 'https://existing-gap-site.example/',
        'hostname' => 'existing-gap-site.example',
        'criticality' => 'medium',
        'status' => 'active',
    ]);

    $this->post(route('scans.quick'), ['url' => 'https://gap-collision-check.example'])
        ->assertSessionHasNoErrors();

    $createdAsset = Asset::where('hostname', 'gap-collision-check.example')->firstOrFail();

    expect($createdAsset->asset_tag)->not->toBe($nextCountTag);
});
