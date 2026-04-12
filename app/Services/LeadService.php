<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\PipelineStage;
use App\Models\LeadSource;
use App\Models\Tag;
use App\Models\User;
use App\Repositories\LeadRepository;
use Illuminate\Support\Facades\Auth;

class LeadService
{
    protected $leadRepository;

    protected $scoringService;

    protected SecurityAuditLogger $securityAuditLogger;

    public function __construct(
        LeadRepository $leadRepository,
        LeadScoringService $scoringService,
        SecurityAuditLogger $securityAuditLogger
    ) {
        $this->leadRepository = $leadRepository;
        $this->scoringService = $scoringService;
        $this->securityAuditLogger = $securityAuditLogger;
    }

    public function getAllLeads(array $filters = [])
    {
        return $this->leadRepository->getAll($filters);
    }

    public function getLeadCreationData(): array
    {
        $tenantId = Auth::user()->tenant_id;

        return [
            'campaigns' => Auth::user()->tenant->campaigns()->get(),
            'leadSources' => LeadSource::where('tenant_id', Auth::user()->tenant_id)
                ->where('is_active', true)
                ->with(['category'])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->groupBy(fn ($s) => $s->category?->name ?? 'Uncategorized'),
            'filterOptions' => [
                'sources' => Lead::query()
                    ->whereNotNull('source')
                    ->where('source', '!=', '')
                    ->distinct()
                    ->orderBy('source')
                    ->pluck('source'),
                'users' => User::query()
                    ->where('tenant_id', $tenantId)
                    ->orderBy('name')
                    ->get(['id', 'name']),
                'stages' => PipelineStage::query()
                    ->orderBy('order')
                    ->orderBy('name')
                    ->get(['id', 'name']),
                'tags' => Tag::query()
                    ->orderBy('name')
                    ->get(['id', 'name']),
            ],
        ];
    }

    public function createLead(array $data): Lead
    {
        $lead = $this->leadRepository->create($data);

        if (isset($data['campaign_id'])) {
            $this->leadRepository->attachToCampaign($lead, $data['campaign_id']);
        }

        return $lead;
    }

    public function getLeadDataForShow(Lead $lead): array
    {
        $scoringData = $this->scoringService->calculateScore($lead);
        $lead->score = $scoringData['total_score'];

        return [
            'lead' => $lead,
            'scoreBreakdown' => $scoringData['breakdown'],
        ];
    }

    public function getLeadEditData(Lead $lead): array
    {
        return [
            'lead' => $lead,
            'campaigns' => Auth::user()->tenant->campaigns()->get(),
            'leadSources' => LeadSource::where('tenant_id', Auth::user()->tenant_id)
                ->where('is_active', true)
                ->with(['category'])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->groupBy(fn ($s) => $s->category?->name ?? 'Uncategorized'),
        ];
    }

    public function updateLead(Lead $lead, array $data): bool
    {
        $updated = $this->leadRepository->update($lead, $data);

        if ($updated && isset($data['campaign_id'])) {
            $this->leadRepository->syncCampaign($lead, $data['campaign_id']);
        }

        return $updated;
    }

    public function deleteLead(Lead $lead, array $auditContext = []): void
    {
        $this->securityAuditLogger->record('lead.deleted', $lead, array_merge([
            'email' => $lead->email,
            'name' => $lead->name,
        ], $auditContext));
        $this->leadRepository->delete($lead);
    }
}
