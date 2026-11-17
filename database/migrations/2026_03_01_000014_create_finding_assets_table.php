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
        Schema::create('finding_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('finding_id')->constrained('threat_findings')->cascadeOnDelete();
            $table->foreignId('asset_id')->constrained('assets')->restrictOnDelete();
            $table->string('relationship_type')->default('affected');
            $table->timestampTz('created_at')->useCurrent();

            $table->unique(['finding_id', 'asset_id']);
            $table->unique(['finding_id', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('finding_assets');
    }
};
