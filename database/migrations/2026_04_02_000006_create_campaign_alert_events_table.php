<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaign_alert_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('campaign_id');
            $table->string('alert_code', 100);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('event_type', 64);
            $table->text('meta')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'campaign_id', 'alert_code'], 'campaign_alert_event_lookup_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_alert_events');
    }
};

