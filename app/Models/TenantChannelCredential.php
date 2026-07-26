<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantChannelCredential extends Model
{
    protected $table = 'tenant_channel_credentials';

    protected $fillable = [
        'tenant_id',
        'twilio_account_sid',
        'twilio_auth_token',
        'twilio_from_number',
        'whatsapp_access_token',
        'whatsapp_phone_number_id',
        'whatsapp_verify_token',
        'whatsapp_app_secret',
    ];

    protected $casts = [
        'twilio_account_sid' => 'encrypted',
        'twilio_auth_token' => 'encrypted',
        'whatsapp_access_token' => 'encrypted',
        'whatsapp_app_secret' => 'encrypted',
    ];

    protected $hidden = [
        'twilio_account_sid',
        'twilio_auth_token',
        'whatsapp_access_token',
        'whatsapp_app_secret',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id', 'id');
    }

    public static function forTenant(string $tenantId): ?self
    {
        return static::query()->where('tenant_id', $tenantId)->first();
    }

    public function hasTwilio(): bool
    {
        return $this->twilio_account_sid && $this->twilio_auth_token && $this->twilio_from_number;
    }

    public function hasWhatsApp(): bool
    {
        return $this->whatsapp_access_token && $this->whatsapp_phone_number_id;
    }

    public function clearTwilio(): void
    {
        $this->update([
            'twilio_account_sid' => null,
            'twilio_auth_token' => null,
            'twilio_from_number' => null,
        ]);
    }

    public function clearWhatsApp(): void
    {
        $this->update([
            'whatsapp_access_token' => null,
            'whatsapp_phone_number_id' => null,
            'whatsapp_verify_token' => null,
            'whatsapp_app_secret' => null,
        ]);
    }

    public function getTwilioAuthToken(): ?string
    {
        return $this->twilio_auth_token ?: null;
    }
}
