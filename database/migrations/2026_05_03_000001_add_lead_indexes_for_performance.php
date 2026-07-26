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
        Schema::table('leads', function (Blueprint $table) {
            $table->index(['tenant_id', 'email']);
            $table->index(['tenant_id', 'phone']);
            $table->index(['tenant_id', 'source']);
            $table->index(['tenant_id', 'pipeline_stage_id']);
            $table->index(['tenant_id', 'is_qualified']);
            $table->index(['tenant_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'email']);
            $table->dropIndex(['tenant_id', 'phone']);
            $table->dropIndex(['tenant_id', 'source']);
            $table->dropIndex(['tenant_id', 'pipeline_stage_id']);
            $table->dropIndex(['tenant_id', 'is_qualified']);
            $table->dropIndex(['tenant_id', 'created_at']);
        });
    }
};