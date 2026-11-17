<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('risk_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('finding_id')->constrained('threat_findings')->cascadeOnDelete();
            $table->unsignedBigInteger('finding_asset_id')->nullable();
            $table->foreignId('assessed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->smallInteger('likelihood');
            $table->smallInteger('impact');
            $table->smallInteger('asset_criticality');
            $table->decimal('risk_score', 5, 2);
            $table->string('risk_level');
            $table->text('justification')->nullable();
            $table->timestampTz('assessed_at')->useCurrent();
            $table->timestamps();
        });

        // Numerical range checks derived from the risk scoring model
        DB::statement('ALTER TABLE risk_assessments ADD CONSTRAINT check_likelihood CHECK (likelihood BETWEEN 1 AND 5)');
        DB::statement('ALTER TABLE risk_assessments ADD CONSTRAINT check_impact CHECK (impact BETWEEN 1 AND 5)');
        DB::statement('ALTER TABLE risk_assessments ADD CONSTRAINT check_asset_criticality CHECK (asset_criticality BETWEEN 1 AND 5)');
        DB::statement('ALTER TABLE risk_assessments ADD CONSTRAINT check_risk_score CHECK (risk_score BETWEEN 20.00 AND 100.00)');

        // Additional integrity constraint: Enforce that finding_asset_id belongs to the same finding_id.
        // Uses PostgreSQL 15+ column-specific ON DELETE SET NULL (finding_asset_id) so deleting a finding-asset link only nulls finding_asset_id.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE risk_assessments ADD CONSTRAINT fk_risk_assessments_finding_asset FOREIGN KEY (finding_id, finding_asset_id) REFERENCES finding_assets (finding_id, id) ON DELETE SET NULL (finding_asset_id)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('risk_assessments');
    }
};
