<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CampaignAlertEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'campaign_id',
        'alert_code',
        'user_id',
        'event_type',
        'meta',
    ];
}

