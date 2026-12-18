<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_delivery_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('application_id')->constrained('applications')->cascadeOnDelete();
            $table->foreignId('delivery_id')->constrained('email_deliveries')->cascadeOnDelete();
            $table->string('event_type', 64);
            $table->string('provider_event_id', 191)->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();

            $table->index(['delivery_id', 'event_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_delivery_events');
    }
};
