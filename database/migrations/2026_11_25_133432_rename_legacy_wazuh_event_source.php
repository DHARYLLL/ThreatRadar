<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('event_sources')) {
            return;
        }

        DB::table('event_sources')
            ->where('name', 'Wazuh SIEM Collector (Demo)')
            ->orWhere('source_type', 'wazuh')
            ->update([
                'name' => 'ThreatRadar URL Scanner (Demo)',
                'source_type' => 'url_scanner',
                'description' => 'Simulated website scanner telemetry feed.',
                'updated_at' => now(),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('event_sources')) {
            return;
        }

        DB::table('event_sources')
            ->where('name', 'ThreatRadar URL Scanner (Demo)')
            ->where('source_type', 'url_scanner')
            ->update([
                'name' => 'Wazuh SIEM Collector (Demo)',
                'source_type' => 'wazuh',
                'description' => 'Simulated Wazuh manager telemetry feed.',
                'updated_at' => now(),
            ]);
    }
};
