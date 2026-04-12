<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\LeadFilter;
use App\Models\LeadSource;
use App\Services\LeadImportService;
use App\Services\LeadService;
use Illuminate\Http\Request;

class LeadsController extends Controller
{
    private const FILTER_KEYS = [
        'search',
        'status',
        'source',
        'assigned_to',
        'pipeline_stage_id',
        'tag_id',
        'min_score',
        'max_score',
        'created_from',
        'created_to',
        'sort_by',
        'sort_order',
    ];

    protected $leadService;
    protected $leadImportService;

    public function __construct(LeadService $leadService, LeadImportService $leadImportService)
    {
        $this->leadService = $leadService;
        $this->leadImportService = $leadImportService;
    }

    public function index(Request $request)
    {
        $filters = $request->only(self::FILTER_KEYS);
        $leads = $this->leadService->getAllLeads($filters);
        $filterOptions = $this->leadService->getLeadCreationData()['filterOptions'];
        $savedFilters = LeadFilter::query()
            ->where('user_id', $request->user()->id)
            ->orderBy('name')
            ->get();

        return view('leads.index', compact('leads', 'filterOptions', 'savedFilters'));
    }

    public function storeFilter(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
        ]);

        $filters = array_filter(
            $request->only(self::FILTER_KEYS),
            fn ($value) => $value !== null && $value !== ''
        );

        LeadFilter::updateOrCreate(
            [
                'tenant_id' => $request->user()->tenant_id,
                'user_id' => $request->user()->id,
                'name' => $request->string('name')->toString(),
            ],
            [
                'filters' => $filters,
            ]
        );

        return redirect()
            ->route('leads.index', $filters)
            ->with('success', 'Filter saved successfully.');
    }

    public function applyFilter(Request $request, LeadFilter $filter)
    {
        abort_if($filter->user_id !== $request->user()->id, 403);

        return redirect()->route('leads.index', $filter->filters ?? []);
    }

    public function destroyFilter(Request $request, LeadFilter $filter)
    {
        abort_if($filter->user_id !== $request->user()->id, 403);
        $filter->delete();

        return redirect()
            ->route('leads.index')
            ->with('success', 'Saved filter deleted.');
    }

    public function exportFilters(Request $request)
    {
        $filters = LeadFilter::query()
            ->where('user_id', $request->user()->id)
            ->orderBy('name')
            ->get(['name', 'filters'])
            ->map(fn ($item) => [
                'name' => $item->name,
                'filters' => $item->filters ?? [],
            ])
            ->values()
            ->toArray();

        $payload = json_encode([
            'version' => 1,
            'exported_at' => now()->toIso8601String(),
            'items' => $filters,
        ], JSON_PRETTY_PRINT);

        return response($payload, 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => 'attachment; filename="lead-filters.json"',
        ]);
    }

    public function importFilters(Request $request)
    {
        $request->validate([
            'filters_file' => 'required|file|mimes:json,txt|max:2048',
        ]);

        $content = (string) file_get_contents($request->file('filters_file')->getRealPath());
        $decoded = json_decode($content, true);

        if (!is_array($decoded) || !isset($decoded['items']) || !is_array($decoded['items'])) {
            return back()->with('error', 'Invalid filters file format.');
        }

        $imported = 0;
        foreach ($decoded['items'] as $item) {
            $name = trim((string) ($item['name'] ?? ''));
            $rawFilters = is_array($item['filters'] ?? null) ? $item['filters'] : [];
            $filters = array_filter(
                array_intersect_key($rawFilters, array_flip(self::FILTER_KEYS)),
                fn ($value) => $value !== null && $value !== ''
            );

            if ($name === '') {
                continue;
            }

            LeadFilter::updateOrCreate(
                [
                    'tenant_id' => $request->user()->tenant_id,
                    'user_id' => $request->user()->id,
                    'name' => $name,
                ],
                [
                    'filters' => $filters,
                ]
            );
            $imported++;
        }

        return redirect()
            ->route('leads.index')
            ->with('success', "Imported {$imported} saved filters.");
    }

    public function create()
    {
        $data = $this->leadService->getLeadCreationData();
        return view('leads.create', $data);
    }

    public function import()
    {
        $data = $this->leadService->getLeadCreationData();
        return view('leads.import', $data);
    }

    public function importStore(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:20480',
            'lead_source_id' => 'nullable|exists:lead_sources,id',
            'source' => 'nullable|string|max:255',
        ]);

        $defaults = [];
        if ($request->filled('lead_source_id')) {
            $defaults['lead_source_id'] = (int) $request->lead_source_id;
        }
        if ($request->filled('source')) {
            $defaults['source'] = (string) $request->source;
        } elseif ($request->filled('lead_source_id')) {
            $defaults['source'] = LeadSource::where('id', $request->lead_source_id)->value('name');
        }

        $result = $this->leadImportService->importCsv($request->file('file'), $defaults);

        return redirect()
            ->route('leads.index')
            ->with('success', "CSV import done. Imported: {$result['imported']}, Skipped: {$result['skipped']}");
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'campaign_id' => 'nullable|exists:campaigns,id',
            'source' => 'nullable|string|max:255',
            'lead_source_id' => 'nullable|exists:lead_sources,id',
        ]);

        $this->leadService->createLead($request->all());

        return redirect()->route('leads.index')->with('success', 'Lead created successfully.');
    }

    public function show(Lead $lead)
    {
        $this->authorize('view', $lead);
        $data = $this->leadService->getLeadDataForShow($lead);
        return view('leads.show', $data);
    }

    public function edit(Lead $lead)
    {
        $this->authorize('update', $lead);
        $data = $this->leadService->getLeadEditData($lead);
        return view('leads.edit', $data);
    }

    public function update(Request $request, Lead $lead)
    {
        $this->authorize('update', $lead);
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'campaign_id' => 'nullable|exists:campaigns,id',
            'source' => 'nullable|string|max:255',
            'lead_source_id' => 'nullable|exists:lead_sources,id',
        ]);

        $this->leadService->updateLead($lead, $request->all());

        return redirect()->route('leads.index')->with('success', 'Lead updated successfully.');
    }

    public function destroy(Lead $lead)
    {
        $this->authorize('delete', $lead);
        $this->leadService->deleteLead($lead);
        return redirect()->route('leads.index')->with('success', 'Lead deleted successfully.');
    }
}
