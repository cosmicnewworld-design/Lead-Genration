<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CampaignAlertAcknowledgement extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'campaign_id',
        'alert_code',
        'owner_user_id',
        'acknowledged_by_user_id',
        'acknowledged_at',
        'resolved_at',
        'escalated_at',
        'last_seen_at',
        'last_notified_at',
        'status',
        'alert_level',
        'notes',
    ];

    protected $casts = [
        'acknowledged_at' => 'datetime',
        'resolved_at' => 'datetime',
        'escalated_at' => 'datetime',
        'last_seen_at' => 'datetime',
        'last_notified_at' => 'datetime',
    ];
}

