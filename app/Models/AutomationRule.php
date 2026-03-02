<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AutomationRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'trigger_source',
        'trigger_event',
        'conditions',
        'actions',
        'tenant_id',
    ];

    protected $casts = [
        'conditions' => 'array',
        'actions' => 'array',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}
