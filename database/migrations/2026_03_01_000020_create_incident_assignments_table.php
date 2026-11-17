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
        Schema::create('incident_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained('incidents')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('assigned_at')->useCurrent();
            $table->timestampTz('unassigned_at')->nullable();
        });

        // Enforce at most one active assignment for the same incident/user pair while preserving full historical records
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE UNIQUE INDEX incident_assignments_active_unique ON incident_assignments (incident_id, user_id) WHERE unassigned_at IS NULL');
        } else {
            Schema::table('incident_assignments', function (Blueprint $table) {
                $table->index(['incident_id', 'user_id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('incident_assignments');
    }
};
