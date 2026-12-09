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
        Schema::dropIfExists('correlation_findings');
        Schema::dropIfExists('correlation_groups');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('correlation_groups', function (Blueprint $table) {
            $table->id();
            $table->string('group_number')->unique();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('status')->default('proposed');
            $table->timestampTz('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('correlation_findings', function (Blueprint $table) {
            $table->foreignId('correlation_group_id')->constrained('correlation_groups')->cascadeOnDelete();
            $table->foreignId('finding_id')->constrained('threat_findings')->cascadeOnDelete();
            $table->text('correlation_reason')->nullable();
            $table->timestampTz('added_at')->useCurrent();

            $table->primary(['correlation_group_id', 'finding_id']);
        });
    }
};
