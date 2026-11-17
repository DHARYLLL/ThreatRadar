<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('wazuh_agents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('integration_id')->constrained('integrations')->restrictOnDelete();
            $table->foreignId('asset_id')->nullable()->constrained('assets')->nullOnDelete();
            $table->string('external_agent_id');
            $table->string('name');
            $table->string('status')->default('never_connected');
            $table->timestampTz('last_keep_alive')->nullable();
            $table->timestamps();

            $table->unique(['integration_id', 'external_agent_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wazuh_agents');
    }
};
