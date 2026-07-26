<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            // Used by VerifyLeadEmailJob
            $table->timestamp('email_verified_at')->nullable()->after('email');

            // Used by SendFollowUps command
            $table->integer('follow_up_count')->default(0)->after('status');
            $table->timestamp('last_follow_up_sent_at')->nullable()->after('follow_up_count');
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn([
                'email_verified_at',
                'follow_up_count',
                'last_follow_up_sent_at',
            ]);
        });
    }
};

