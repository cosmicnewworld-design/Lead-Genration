<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calls', function (Blueprint $table) {
            $table->id();

            // Note: Is project me tenant_id kolumns foreign constraints ke type mismatch ka risk ho sakta hai.
            // Production deploy ke dauran migration crash avoid karne ke liye calls table me FK constraints add nahi kiye.
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('lead_id');
            $table->index(['tenant_id', 'lead_id']);

            $table->string('provider')->default('twilio'); // twilio (future: exotel)
            $table->string('to', 32);
            $table->string('from', 32);

            $table->string('twilio_sid')->nullable();
            $table->string('status')->default('queued'); // queued, ringing, in-progress, completed
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->decimal('cost', 10, 4)->nullable();
            $table->string('recording_url', 2048)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calls');
    }
};

