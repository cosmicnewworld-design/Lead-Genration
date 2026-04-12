<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campaign_alert_acknowledgements', function (Blueprint $table) {
            $table->unsignedBigInteger('owner_user_id')->nullable()->after('alert_code');
            $table->string('status', 32)->default('open')->after('notes');
            $table->string('alert_level', 32)->nullable()->after('status');
            $table->timestamp('resolved_at')->nullable()->after('acknowledged_at');
            $table->timestamp('escalated_at')->nullable()->after('resolved_at');
            $table->timestamp('last_seen_at')->nullable()->after('escalated_at');
            $table->timestamp('last_notified_at')->nullable()->after('last_seen_at');
            $table->index(['tenant_id', 'status'], 'campaign_alert_ack_tenant_status_idx');
        });

        DB::table('campaign_alert_acknowledgements')
            ->whereNotNull('acknowledged_at')
            ->update(['status' => 'acknowledged']);
    }

    public function down(): void
    {
        Schema::table('campaign_alert_acknowledgements', function (Blueprint $table) {
            $table->dropIndex('campaign_alert_ack_tenant_status_idx');
            $table->dropColumn([
                'owner_user_id',
                'status',
                'alert_level',
                'resolved_at',
                'escalated_at',
                'last_seen_at',
                'last_notified_at',
            ]);
        });
    }
};

