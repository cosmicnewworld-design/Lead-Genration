<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lead extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'status',
        'tenant_id',
        'source',
        'score', // Make score fillable
        'company',
        'job_title',
        'website',
        'notes',
        'pipeline_stage_id',
        'assigned_to_user_id',
        'lead_source_id',
        'custom_fields',
        'enrichment_data',
        'last_contacted_at',
        'email_verified_at',
        'follow_up_count',
        'last_follow_up_sent_at',
        'is_qualified',
        'do_not_contact',
        'unsubscribed_at',
        'bounced_at',
        'last_email_status',
    ];

    protected $casts = [
        'custom_fields' => 'array',
        'enrichment_data' => 'array',
        'last_contacted_at' => 'datetime',
        'email_verified_at' => 'datetime',
        'last_follow_up_sent_at' => 'datetime',
        'is_qualified' => 'boolean',
        'do_not_contact' => 'boolean',
        'unsubscribed_at' => 'datetime',
        'bounced_at' => 'datetime',
        'pipeline_stage_id' => 'integer',
        'assigned_to_user_id' => 'integer',
        'lead_source_id' => 'integer',
    ];

    /**
     * Get the tenant that owns the lead.
     */
    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Get the activities for the lead.
     */
    public function activities()
    {
        return $this->hasMany(Activity::class);
    }

    /**
     * Get the attachments for the lead.
     */
    public function attachments()
    {
        return $this->hasMany(Attachment::class);
    }

    /**
     * Get the source of the lead.
     */
    public function source()
    {
        return $this->belongsTo(LeadSource::class, 'lead_source_id');
    }

    /**
     * Alias for source() (some code expects leadSource()).
     */
    public function leadSource(): BelongsTo
    {
        return $this->source();
    }

    public function pipelineStage(): BelongsTo
    {
        return $this->belongsTo(PipelineStage::class, 'pipeline_stage_id');
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function calls(): HasMany
    {
        return $this->hasMany(Call::class);
    }

    public function campaigns(): BelongsToMany
    {
        return $this->belongsToMany(Campaign::class, 'campaign_lead')
            ->withPivot([
                'status',
                'current_step_id',
                'processed_at',
                'opened_at',
                'clicked_at',
                'replied_at',
            ])
            ->withTimestamps();
    }
}
