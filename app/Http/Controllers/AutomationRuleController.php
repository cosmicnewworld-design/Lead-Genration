<?php

namespace App\Http\Controllers;

use App\Models\AutomationRule;
use App\Services\SecurityAuditLogger;
use Illuminate\Http\Request;

class AutomationRuleController extends Controller
{
    public function __construct(
        protected SecurityAuditLogger $securityAuditLogger
    ) {
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $automationRules = AutomationRule::all();
        return view('automation-rules.index', compact('automationRules'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('automation-rules.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'trigger_source' => 'required|string',
            'trigger_event' => 'required|string',
            'action_type' => 'required|string',
            'action_data' => 'nullable|json',
        ]);

        $actions = $this->buildActions($validatedData['action_type'], $validatedData['action_data'] ?? null);

        $automationRule = new AutomationRule([
            'name' => $validatedData['name'],
            'trigger_source' => $validatedData['trigger_source'],
            'trigger_event' => $validatedData['trigger_event'],
            'conditions' => [],
            'actions' => $actions,
            'tenant_id' => auth()->user()->tenant_id,
        ]);

        $automationRule->save();

        $this->securityAuditLogger->record('automation_rule.created', $automationRule, [
            'name' => $automationRule->name,
        ]);

        return redirect()->route('automation-rules.index')->with('success', 'Automation rule created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(AutomationRule $automationRule)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(AutomationRule $automationRule)
    {
        return view('automation-rules.edit', compact('automationRule'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, AutomationRule $automationRule)
    {
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'trigger_source' => 'required|string',
            'trigger_event' => 'required|string',
            'action_type' => 'required|string',
            'action_data' => 'nullable|json',
        ]);

        $actions = $this->buildActions($validatedData['action_type'], $validatedData['action_data'] ?? null);

        $automationRule->update([
            'name' => $validatedData['name'],
            'trigger_source' => $validatedData['trigger_source'],
            'trigger_event' => $validatedData['trigger_event'],
            'conditions' => [],
            'actions' => $actions,
        ]);

        $this->securityAuditLogger->record('automation_rule.updated', $automationRule, [
            'name' => $automationRule->name,
        ]);

        return redirect()->route('automation-rules.index')->with('success', 'Automation rule updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(AutomationRule $automationRule)
    {
        $this->securityAuditLogger->record('automation_rule.deleted', $automationRule, [
            'name' => $automationRule->name,
        ]);
        $automationRule->delete();

        return redirect()->route('automation-rules.index')->with('success', 'Automation rule deleted successfully.');
    }

    private function buildActions(string $actionType, ?string $actionDataJson): array
    {
        $decoded = [];
        if (!empty($actionDataJson)) {
            $maybeDecoded = json_decode($actionDataJson, true);
            $decoded = is_array($maybeDecoded) ? $maybeDecoded : [];
        }

        return [
            [
                'type' => $actionType,
                'data' => $decoded,
            ],
        ];
    }
}
