<?php

namespace App\Repositories;

use App\Models\Lead;
use App\Models\LeadSource;
use Illuminate\Support\Facades\Auth;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class LeadRepository
{
    public function getAll(array $filters = []): LengthAwarePaginator
    {
        $query = Lead::query();

        $searchTerm = $filters['search'] ?? null;
        if (!empty($searchTerm)) {
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', "%{$searchTerm}%")
                  ->orWhere('email', 'like', "%{$searchTerm}%");
            });
        }

        $status = $filters['status'] ?? null;
        if (!empty($status)) {
            $query->where('status', $status);
        }

        $source = $filters['source'] ?? null;
        if (!empty($source)) {
            $query->where('source', $source);
        }

        $assignedTo = $filters['assigned_to'] ?? null;
        if (!empty($assignedTo)) {
            $query->where('assigned_to_user_id', (int) $assignedTo);
        }

        $stageId = $filters['pipeline_stage_id'] ?? null;
        if (!empty($stageId)) {
            $query->where('pipeline_stage_id', (int) $stageId);
        }

        $tagId = $filters['tag_id'] ?? null;
        if (!empty($tagId)) {
            $query->whereHas('tags', function ($q) use ($tagId) {
                $q->where('tags.id', (int) $tagId);
            });
        }

        $minScore = $filters['min_score'] ?? null;
        if ($minScore !== null && $minScore !== '') {
            $query->where('score', '>=', (int) $minScore);
        }

        $maxScore = $filters['max_score'] ?? null;
        if ($maxScore !== null && $maxScore !== '') {
            $query->where('score', '<=', (int) $maxScore);
        }

        $createdFrom = $filters['created_from'] ?? null;
        if (!empty($createdFrom)) {
            $query->whereDate('created_at', '>=', $createdFrom);
        }

        $createdTo = $filters['created_to'] ?? null;
        if (!empty($createdTo)) {
            $query->whereDate('created_at', '<=', $createdTo);
        }

        $allowedSortColumns = ['name', 'email', 'score', 'created_at'];
        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortOrder = strtolower((string) ($filters['sort_order'] ?? 'desc'));

        if (!in_array($sortBy, $allowedSortColumns, true)) {
            $sortBy = 'created_at';
        }
        if (!in_array($sortOrder, ['asc', 'desc'], true)) {
            $sortOrder = 'desc';
        }

        return $query
            ->orderBy($sortBy, $sortOrder)
            ->paginate(15)
            ->withQueryString();
    }

    public function create(array $data): Lead
    {
        $data['tenant_id'] = Auth::user()->tenant_id;
        $data['status'] = $data['status'] ?? 'New';
        if (Auth::user()->tenant->business) {
            $data['business_id'] = Auth::user()->tenant->business->id;
        }

        // If lead_source_id is provided, copy a human readable label into `source`
        if (!empty($data['lead_source_id'])) {
            $leadSource = LeadSource::where('tenant_id', $data['tenant_id'])
                ->where('id', $data['lead_source_id'])
                ->first();
            if ($leadSource) {
                $data['source'] = $leadSource->name;
            }
        }

        // De-dupe: if same email already exists for tenant, update it instead of creating a duplicate
        if (!empty($data['email'])) {
            $existing = Lead::where('tenant_id', $data['tenant_id'])->where('email', $data['email'])->first();
            if ($existing) {
                $existing->update($data);
                return $existing;
            }
        }
        
        // The controller validates the data, so it should be safe for mass assignment
        return Lead::create($data);
    }
    
    public function update(Lead $lead, array $data): bool
    {
        return $lead->update($data);
    }

    public function attachToCampaign(Lead $lead, int $campaignId): void
    {
        $lead->campaigns()->syncWithoutDetaching([$campaignId]);
    }

    public function syncCampaign(Lead $lead, ?int $campaignId): void
    {
        $lead->campaigns()->sync($campaignId ? [$campaignId] : []);
    }

    public function delete(Lead $lead): void
    {
        $lead->delete();
    }
}
