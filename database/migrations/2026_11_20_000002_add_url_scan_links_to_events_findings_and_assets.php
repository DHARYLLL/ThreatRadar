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
        Schema::table('assets', function (Blueprint $table) {
            $table->string('url', 2048)->nullable()->after('name');
        });

        Schema::table('security_events', function (Blueprint $table) {
            $table->foreignId('url_scan_id')->nullable()->after('id')->constrained('url_scans')->nullOnDelete();
            $table->index('url_scan_id');
        });

        Schema::table('threat_findings', function (Blueprint $table) {
            $table->foreignId('url_scan_id')->nullable()->after('finding_number')->constrained('url_scans')->nullOnDelete();
            $table->index('url_scan_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('threat_findings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('url_scan_id');
        });

        Schema::table('security_events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('url_scan_id');
        });

        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn('url');
        });
    }
};
