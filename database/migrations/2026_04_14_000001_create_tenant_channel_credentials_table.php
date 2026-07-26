<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_channel_credentials', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id');
            $table->text('twilio_account_sid')->nullable();
            $table->text('twilio_auth_token')->nullable();
            $table->string('twilio_from_number', 48)->nullable();
            $table->text('whatsapp_access_token')->nullable();
            $table->string('whatsapp_phone_number_id', 64)->nullable()->unique();
            $table->string('whatsapp_verify_token', 255)->nullable();
            $table->text('whatsapp_app_secret')->nullable();
            $table->timestamps();

            $table->unique('tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_channel_credentials');
    }
};
