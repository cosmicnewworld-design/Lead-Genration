<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConnectedEmail extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'user_id',
        'email',
        'provider',
        'access_token',
        'refresh_token',
        'token_expires_at',
        'is_active',
        'daily_sent_count',
        'last_reset_date',
        'settings',
    ];

    protected $casts = [
        'token_expires_at' => 'datetime',
        'settings' => 'json',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isTokenExpired(): bool
    {
        if (!$this->token_expires_at) {
            return false;
        }

        return $this->token_expires_at->isPast();
    }

    public function resetDailyCount(): void
    {
        $this->update([
            'daily_sent_count' => 0,
            'last_reset_date' => today(),
        ]);
    }
}
