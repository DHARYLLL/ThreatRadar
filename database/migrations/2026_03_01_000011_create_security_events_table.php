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
        Schema::create('security_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_source_id')->constrained('event_sources')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('external_event_id')->nullable();
            $table->string('event_type');
            $table->jsonb('raw_payload');
            $table->timestampTz('occurred_at')->nullable()->index();
            $table->timestampTz('received_at')->useCurrent();
            $table->timestamps();

            $table->unique(['event_source_id', 'external_event_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('security_events');
    }
};
