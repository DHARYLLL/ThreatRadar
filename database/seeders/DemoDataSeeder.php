<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Optional standalone demo seeder for previewing the ThreatRadar dashboard.
 * Not included in DatabaseSeeder. Run manually with:
 * php artisan db:seed --class=DemoDataSeeder
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $serverTypeId = DB::table('asset_types')->where('name', 'Server')->value('id')
            ?? DB::table('asset_types')->value('id');
        $appTypeId = DB::table('asset_types')->where('name', 'Web Application')->value('id')
            ?? $serverTypeId;
        $workstationTypeId = DB::table('asset_types')->where('name', 'Workstation')->value('id')
            ?? $serverTypeId;

        $categories = DB::table('threat_categories')->pluck('id', 'name');

        // 1. Assets
        $assets = [
            [
                'asset_tag' => 'AST-001',
                'asset_type_id' => $serverTypeId,
                'name' => 'Core Identity Gateway',
                'hostname' => 'idp-gw-01.internal',
                'ip_address' => '10.24.10.15',
                'operating_system' => 'Ubuntu 24.04 LTS',
                'location' => 'Primary DC - Rack A2',
                'criticality' => 'critical',
                'status' => 'active',
                'description' => 'Primary SSO and authentication gateway.',
            ],
            [
                'asset_tag' => 'AST-002',
                'asset_type_id' => $appTypeId,
                'name' => 'Customer Portal API',
                'hostname' => 'api-portal.internal',
                'ip_address' => '10.24.20.42',
                'operating_system' => 'Debian 12',
                'location' => 'DMZ Segment B',
                'criticality' => 'high',
                'status' => 'active',
                'description' => 'External-facing REST gateway.',
            ],
            [
                'asset_tag' => 'AST-003',
                'asset_type_id' => $workstationTypeId,
                'name' => 'Finance Workstation 14',
                'hostname' => 'fin-ws-14.corp',
                'ip_address' => '10.24.55.114',
                'operating_system' => 'Windows 11 Pro',
                'location' => 'HQ Floor 3',
                'criticality' => 'medium',
                'status' => 'active',
                'description' => 'Accounting department endpoint.',
            ],
        ];

        $assetIds = [];
        foreach ($assets as $asset) {
            DB::table('assets')->updateOrInsert(
                ['asset_tag' => $asset['asset_tag']],
                array_merge($asset, ['created_at' => $now, 'updated_at' => $now])
            );
            $assetIds[$asset['asset_tag']] = DB::table('assets')->where('asset_tag', $asset['asset_tag'])->value('id');
        }

        // 2. Event Source
        DB::table('event_sources')->updateOrInsert(
            ['name' => 'ThreatRadar URL Scanner (Demo)'],
            [
                'source_type' => 'url_scanner',
                'description' => 'Simulated website scanner telemetry feed.',
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );
        $sourceId = DB::table('event_sources')->where('name', 'ThreatRadar URL Scanner (Demo)')->value('id');

        // 3. Security Events (spread across last 7 days for real trend bars)
        $events = [
            ['ext' => 'DEMO-EVT-001', 'type' => 'ssh_brute_force', 'daysAgo' => 6],
            ['ext' => 'DEMO-EVT-002', 'type' => 'phishing_link_click', 'daysAgo' => 5],
            ['ext' => 'DEMO-EVT-003', 'type' => 'phishing_attachment', 'daysAgo' => 5],
            ['ext' => 'DEMO-EVT-004', 'type' => 'cve_scan_hit', 'daysAgo' => 4],
            ['ext' => 'DEMO-EVT-005', 'type' => 'suspicious_powershell', 'daysAgo' => 3],
            ['ext' => 'DEMO-EVT-006', 'type' => 'malware_quarantine', 'daysAgo' => 3],
            ['ext' => 'DEMO-EVT-007', 'type' => 's3_public_acl', 'daysAgo' => 2],
            ['ext' => 'DEMO-EVT-008', 'type' => 'ssh_brute_force', 'daysAgo' => 1],
            ['ext' => 'DEMO-EVT-009', 'type' => 'credential_spray', 'daysAgo' => 1],
            ['ext' => 'DEMO-EVT-010', 'type' => 'cve_exploit_attempt', 'daysAgo' => 0],
            ['ext' => 'DEMO-EVT-011', 'type' => 'ransomware_behavior', 'daysAgo' => 0],
            ['ext' => 'DEMO-EVT-012', 'type' => 'api_token_leak', 'daysAgo' => 0],
        ];

        $eventIds = [];
        foreach ($events as $ev) {
            $ts = $now->copy()->subDays($ev['daysAgo'])->subHours(2);
            DB::table('security_events')->updateOrInsert(
                ['event_source_id' => $sourceId, 'external_event_id' => $ev['ext']],
                [
                    'event_type' => $ev['type'],
                    'raw_payload' => json_encode(['demo' => true, 'event_type' => $ev['type']]),
                    'occurred_at' => $ts,
                    'received_at' => $ts,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
            $eventIds[$ev['ext']] = DB::table('security_events')
                ->where('event_source_id', $sourceId)
                ->where('external_event_id', $ev['ext'])
                ->value('id');
        }

        // 4. Threat Findings
        $findings = [
            [
                'num' => 'FND-2026-0001',
                'cat' => 'malware',
                'evt' => 'DEMO-EVT-011',
                'title' => 'Suspicious ransomware encryption behavior on Finance WS-14',
                'severity' => 'critical',
                'status' => 'investigating',
                'asset' => 'AST-003',
                'l' => 5, 'i' => 5, 'a' => 3,
            ],
            [
                'num' => 'FND-2026-0002',
                'cat' => 'brute_force',
                'evt' => 'DEMO-EVT-008',
                'title' => 'Sustained SSH credential spray against Identity Gateway',
                'severity' => 'high',
                'status' => 'open',
                'asset' => 'AST-001',
                'l' => 4, 'i' => 4, 'a' => 5,
            ],
            [
                'num' => 'FND-2026-0003',
                'cat' => 'vulnerability',
                'evt' => 'DEMO-EVT-010',
                'title' => 'Unpatched OpenSSL exposure detected on Customer Portal API',
                'severity' => 'high',
                'status' => 'open',
                'asset' => 'AST-002',
                'l' => 4, 'i' => 4, 'a' => 4,
            ],
            [
                'num' => 'FND-2026-0004',
                'cat' => 'data_exposure',
                'evt' => 'DEMO-EVT-012',
                'title' => 'Exposed service token flagged in telemetry payload',
                'severity' => 'medium',
                'status' => 'triaged',
                'asset' => 'AST-002',
                'l' => 3, 'i' => 3, 'a' => 4,
            ],
            [
                'num' => 'FND-2026-0005',
                'cat' => 'phishing',
                'evt' => 'DEMO-EVT-002',
                'title' => 'Spear-phishing link clicked by accounting workstation',
                'severity' => 'low',
                'status' => 'resolved',
                'asset' => 'AST-003',
                'l' => 2, 'i' => 2, 'a' => 2,
            ],
        ];

        $findingIds = [];
        foreach ($findings as $idx => $f) {
            $catId = $categories[$f['cat']] ?? $categories->first();
            DB::table('threat_findings')->updateOrInsert(
                ['finding_number' => $f['num']],
                [
                    'threat_category_id' => $catId,
                    'security_event_id' => $eventIds[$f['evt']] ?? null,
                    'title' => $f['title'],
                    'description' => 'Sample finding seeded via DemoDataSeeder for dashboard verification.',
                    'severity' => $f['severity'],
                    'status' => $f['status'],
                    'detected_at' => $now->copy()->subHours($idx * 6),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
            $fid = DB::table('threat_findings')->where('finding_number', $f['num'])->value('id');
            $findingIds[$f['num']] = $fid;

            $aid = $assetIds[$f['asset']];
            DB::table('finding_assets')->updateOrInsert(
                ['finding_id' => $fid, 'asset_id' => $aid],
                ['created_at' => $now]
            );
            $faId = DB::table('finding_assets')
                ->where('finding_id', $fid)
                ->where('asset_id', $aid)
                ->value('id');

            $score = round((($f['l'] * 0.40) + ($f['i'] * 0.40) + ($f['a'] * 0.20)) * 20, 2);
            $level = $score >= 80 ? 'critical' : ($score >= 60 ? 'high' : ($score >= 40 ? 'medium' : 'low'));

            if (! DB::table('risk_assessments')->where('finding_id', $fid)->exists()) {
                DB::table('risk_assessments')->insert([
                    'finding_id' => $fid,
                    'finding_asset_id' => $faId,
                    'likelihood' => $f['l'],
                    'impact' => $f['i'],
                    'asset_criticality' => $f['a'],
                    'risk_score' => $score,
                    'risk_level' => $level,
                    'justification' => 'Calculated via R = (0.40L + 0.40I + 0.20A) × 20.',
                    'assessed_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // 5. Incidents
        $incidents = [
            [
                'num' => 'INC-2026-0001',
                'title' => 'Endpoint Ransomware Containment — Finance WS-14',
                'severity' => 'critical',
                'status' => 'investigating',
                'finding' => 'FND-2026-0001',
            ],
            [
                'num' => 'INC-2026-0002',
                'title' => 'Identity Gateway Brute-Force Mitigation',
                'severity' => 'high',
                'status' => 'open',
                'finding' => 'FND-2026-0002',
            ],
        ];

        foreach ($incidents as $inc) {
            DB::table('incidents')->updateOrInsert(
                ['incident_number' => $inc['num']],
                [
                    'title' => $inc['title'],
                    'description' => 'Demo incident seeded for operational overview testing.',
                    'severity' => $inc['severity'],
                    'status' => $inc['status'],
                    'detected_at' => $now->copy()->subHours(3),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
            $iid = DB::table('incidents')->where('incident_number', $inc['num'])->value('id');
            DB::table('incident_findings')->updateOrInsert(
                ['incident_id' => $iid, 'finding_id' => $findingIds[$inc['finding']]],
                ['created_at' => $now]
            );
        }
    }
}
