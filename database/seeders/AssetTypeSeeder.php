<?php

namespace Database\Seeders;

use App\Models\AssetType;
use Illuminate\Database\Seeder;

class AssetTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $types = [
            [
                'name' => 'Server',
                'description' => 'On-premise or virtual servers hosting infrastructure and workloads.',
            ],
            [
                'name' => 'Workstation',
                'description' => 'Employee endpoints, laptops, and desktop computers.',
            ],
            [
                'name' => 'Network Device',
                'description' => 'Firewalls, routers, switches, and security gateways.',
            ],
            [
                'name' => 'Cloud Resource',
                'description' => 'Cloud instances, storage buckets, and serverless assets.',
            ],
            [
                'name' => 'Database',
                'description' => 'Production and internal database clusters and instances.',
            ],
            [
                'name' => 'Web Application',
                'description' => 'Public and internal web services, APIs, and portals.',
            ],
        ];

        foreach ($types as $type) {
            AssetType::updateOrCreate(
                ['name' => $type['name']],
                $type
            );
        }
    }
}
