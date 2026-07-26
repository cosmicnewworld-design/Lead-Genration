<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lead_import_runs', function (Blueprint $table) {
            $table->foreignId('parent_run_id')
                ->nullable()
                ->after('tenant_id')
                ->constrained('lead_import_runs')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('lead_import_runs', function (Blueprint $table) {
            $table->dropForeign(['parent_run_id']);
        });
    }
};
