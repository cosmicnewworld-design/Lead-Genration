<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\SecurityAuditLog;
use App\Services\LeadService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class LeadController extends Controller
{
    public function __construct(
        protected LeadService $leadService
    ) {
    }

    /**
     * Display a listing of leads
     */
    public function index(Request $request): JsonResponse
    {
        $tenantId = $request->user()?->tenant_id;
        if (!$tenantId) {
            return response()->json([
                'success' => false,
                'message' => 'Tenant context not found for authenticated user.',
            ], 403);
        }

        $query = Lead::where('tenant_id', $tenantId);

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by score
        if ($request->has('min_score')) {
            $query->where('score', '>=', $request->min_score);
        }

        // Filter by assigned user
        if ($request->has('assigned_to')) {
            $query->where('assigned_to_user_id', $request->assigned_to);
        }

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('company', 'like', "%{$search}%");
            });
        }

        // Pagination
        $perPage = (int) $request->get('per_page', 15);
        $perPage = max(1, min($perPage, 100));
        $leads = $query->with(['assignedTo', 'pipelineStage'])->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $leads,
        ]);
    }

    /**
     * Store a newly created lead
     */
    public function store(Request $request): JsonResponse
    {
        $tenantId = $request->user()?->tenant_id;
        if (!$tenantId) {
            return response()->json([
                'success' => false,
                'message' => 'Tenant context not found for authenticated user.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:20',
            'company' => 'nullable|string|max:255',
            'job_title' => 'nullable|string|max:255',
            'website' => 'nullable|url|max:255',
            'source' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $leadData = $validator->validated();
        $leadData['tenant_id'] = $tenantId;
        $leadData['status'] = $leadData['status'] ?? 'New';

        $lead = Lead::create($leadData);

        // Audit log
        SecurityAuditLog::create([
            'tenant_id' => $tenantId,
            'user_id' => $request->user()->id,
            'action' => 'lead.created',
            'subject_type' => 'lead',
            'subject_id' => $lead->id,
            'properties' => ['lead_data' => $leadData],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'success' => true,
            'data' => $lead,
            'message' => 'Lead created successfully',
        ], 201);
    }

    /**
     * Display the specified lead
     */
    public function show(Lead $lead): JsonResponse
    {
        if ($lead->tenant_id !== request()->user()?->tenant_id) {
            return response()->json([
                'success' => false,
                'message' => 'Lead not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $lead->load(['pipelineStage', 'assignedTo', 'tags']),
        ]);
    }

    /**
     * Update the specified lead
     */
    public function update(Request $request, Lead $lead): JsonResponse
    {
        if ($lead->tenant_id !== $request->user()?->tenant_id) {
            return response()->json([
                'success' => false,
                'message' => 'Lead not found',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|max:255',
            'phone' => 'nullable|string|max:20',
            'company' => 'nullable|string|max:255',
            'job_title' => 'nullable|string|max:255',
            'website' => 'nullable|url|max:255',
            'status' => 'sometimes|string|max:255',
            'score' => 'sometimes|integer',
            'is_qualified' => 'sometimes|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $lead->update($validator->validated());

        // Audit log
        SecurityAuditLog::create([
            'tenant_id' => $request->user()->tenant_id,
            'user_id' => $request->user()->id,
            'action' => 'lead.updated',
            'subject_type' => 'lead',
            'subject_id' => $lead->id,
            'properties' => ['updated_fields' => array_keys($validator->validated())],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'success' => true,
            'data' => $lead,
            'message' => 'Lead updated successfully',
        ]);
    }

    /**
     * Remove the specified lead
     */
    public function destroy(Lead $lead): JsonResponse
    {
        if ($lead->tenant_id !== request()->user()?->tenant_id) {
            return response()->json([
                'success' => false,
                'message' => 'Lead not found',
            ], 404);
        }

        $this->authorize('delete', $lead);

        $this->leadService->deleteLead($lead, ['via' => 'api_v1']);

        // Audit log
        SecurityAuditLog::create([
            'tenant_id' => request()->user()->tenant_id,
            'user_id' => request()->user()->id,
            'action' => 'lead.deleted',
            'subject_type' => 'lead',
            'subject_id' => $lead->id,
            'properties' => ['lead_name' => $lead->name, 'lead_email' => $lead->email],
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Lead deleted successfully',
        ]);
    }
}
