<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->boolean('do_not_contact')->default(false)->after('is_qualified');
            $table->timestamp('unsubscribed_at')->nullable()->after('do_not_contact');
            $table->timestamp('bounced_at')->nullable()->after('unsubscribed_at');
            $table->string('last_email_status')->nullable()->after('bounced_at');

            $table->index(['tenant_id', 'do_not_contact']);
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'do_not_contact']);
            $table->dropColumn([
                'do_not_contact',
                'unsubscribed_at',
                'bounced_at',
                'last_email_status',
            ]);
        });
    }
};

