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
        Schema::create('threat_findings', function (Blueprint $table) {
            $table->id();
            $table->string('finding_number')->unique();
            $table->foreignId('threat_category_id')->constrained('threat_categories')->restrictOnDelete();
            $table->foreignId('security_event_id')->nullable()->constrained('security_events')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('description');
            $table->string('severity')->default('medium')->index();
            $table->string('status')->default('new');
            $table->timestampTz('detected_at')->nullable()->index();
            $table->timestamps();

            $table->index(['threat_category_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('threat_findings');
    }
};
