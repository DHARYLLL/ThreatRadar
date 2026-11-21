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
        Schema::create('url_scans', function (Blueprint $table) {
            $table->id();
            $table->string('scan_number')->unique();
            $table->foreignId('submitted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('asset_id')->nullable()->constrained('assets')->nullOnDelete();
            $table->string('submitted_url', 2048);
            $table->string('normalized_url', 2048);
            $table->string('final_url', 2048)->nullable();
            $table->string('domain');
            $table->ipAddress('resolved_ip')->nullable();
            $table->smallInteger('http_status_code')->nullable();
            $table->string('status', 50)->default('queued');
            $table->string('verdict', 50)->default('unknown');
            $table->decimal('risk_score', 5, 2)->nullable();
            $table->integer('findings_count')->default(0);
            $table->jsonb('scan_summary')->nullable();
            $table->text('error_message')->nullable();
            $table->timestampTz('started_at')->nullable();
            $table->timestampTz('completed_at')->nullable();
            $table->timestamps();

            $table->index('domain');
            $table->index('status');
            $table->index('verdict');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('url_scans');
    }
};
