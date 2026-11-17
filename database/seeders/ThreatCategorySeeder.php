<?php

namespace Database\Seeders;

use App\Models\ThreatCategory;
use Illuminate\Database\Seeder;

class ThreatCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Phishing',
                'description' => 'Deceptive communications, credential harvesting, and spear-phishing attempts.',
            ],
            [
                'name' => 'Malware',
                'description' => 'Malicious software, ransomware, trojans, worms, and suspicious binaries.',
            ],
            [
                'name' => 'Brute Force',
                'description' => 'Automated credential stuffing, password spraying, and authentication flooding.',
            ],
            [
                'name' => 'Vulnerability',
                'description' => 'Unpatched flaws, misconfigurations, and software exposure (CVEs).',
            ],
            [
                'name' => 'Data Exposure',
                'description' => 'Unsecured credentials, leaked sensitive data, and publicly exposed storage.',
            ],
        ];

        foreach ($categories as $category) {
            ThreatCategory::updateOrCreate(
                ['name' => $category['name']],
                $category
            );
        }
    }
}
