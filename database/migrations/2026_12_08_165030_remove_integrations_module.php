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
        if (Schema::hasTable('event_sources') && Schema::hasColumn('event_sources', 'integration_id')) {
            Schema::table('event_sources', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('integration_id');
            });
        }

        Schema::dropIfExists('integrations');

        DB::table('permissions')->where('name', 'integrations.manage')->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('integrations', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('provider');
            $table->string('status')->default('inactive');
            $table->jsonb('configuration')->nullable();
            $table->text('credentials')->nullable();
            $table->timestampTz('last_connected_at')->nullable();
            $table->timestamps();
        });

        if (Schema::hasTable('event_sources') && ! Schema::hasColumn('event_sources', 'integration_id')) {
            Schema::table('event_sources', function (Blueprint $table): void {
                $table->foreignId('integration_id')->nullable()->after('id')->constrained('integrations')->nullOnDelete();
            });
        }
    }
};
