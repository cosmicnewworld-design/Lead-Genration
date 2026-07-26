<?php

namespace App\Services;

use App\Models\AutomationRule;
use App\Models\ConnectedEmail;
use App\Models\Lead;
use App\Models\Tag;
use Illuminate\Support\Facades\Log;

class AutomationEngine
{
    public function runLeadCreated(Lead $lead): void
    {
        $rules = AutomationRule::where('tenant_id', $lead->tenant_id)
            ->where('trigger_source', 'lead')
            ->where('trigger_event', 'created')
            ->get();

        foreach ($rules as $rule) {
            $this->executeActions($rule, $lead);
        }
    }

    protected function executeActions(AutomationRule $rule, Lead $lead): void
    {
        $actions = $rule->actions ?? [];

        foreach ($actions as $action) {
            $type = $action['type'] ?? null;
            $data = $action['data'] ?? [];

            try {
                if ($type === 'send_email') {
                    $this->handleSendEmail($lead, $data);
                } elseif ($type === 'add_tag') {
                    $this->handleAddTag($lead, $data);
                }
            } catch (\Throwable $e) {
                Log::error('Automation action failed', [
                    'rule_id' => $rule->id,
                    'lead_id' => $lead->id,
                    'action_type' => $type,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    protected function handleSendEmail(Lead $lead, array $data): void
    {
        // Avoid sending to empty/invalid emails (scrapers may not always find email).
        if (empty($lead->email) || !filter_var($lead->email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        // Enforce suppression / unsubscribe safety.
        if ($lead->do_not_contact || $lead->unsubscribed_at || $lead->bounced_at) {
            return;
        }

        $subject = $data['subject'] ?? 'Welcome';
        $body = $data['body'] ?? 'Thank you for your interest.';

        /** @var ConnectedEmail|null $connectedEmail */
        $connectedEmails = ConnectedEmail::where('tenant_id', $lead->tenant_id)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        // Prefer Resend-connected account if present.
        $connectedEmail = $connectedEmails->firstWhere(function (ConnectedEmail $email) {
            $settings = $email->settings ?? [];
            return ($settings['email_provider'] ?? $settings['provider'] ?? null) === 'resend';
        }) ?? $connectedEmails->first();

        if (!$connectedEmail) {
            return;
        }

        $sent = app(EmailIntegrationService::class)->sendViaProvider(
            $connectedEmail,
            $lead->email,
            $subject,
            $body
        );

        if ($sent) {
            $lead->update([
                'status' => 'Contacted',
                'last_contacted_at' => now(),
                'last_email_status' => 'sent',
            ]);
        }
    }

    protected function handleAddTag(Lead $lead, array $data): void
    {
        $tagName = $data['name'] ?? null;
        if (!$tagName) {
            return;
        }

        $tag = Tag::firstOrCreate(
            [
                'name' => $tagName,
                'tenant_id' => $lead->tenant_id,
            ],
            [
                'color' => $data['color'] ?? '#4F46E5',
            ]
        );

        if (method_exists($lead, 'tags')) {
            $lead->tags()->syncWithoutDetaching([$tag->id]);
        }
    }
}

