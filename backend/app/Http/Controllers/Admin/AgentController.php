<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AgentDisplaySetting;
use App\Models\User;
use App\Support\ActivityLog;
use App\Support\AgentDetails;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Admin management of approved agents (B4): display settings, suspend, reactivate. */
class AgentController extends Controller
{
    public function index(): View
    {
        return view('admin.agents.index', [
            'agents' => User::where('role', 'agent')->with('agentProfile')->orderBy('name')->paginate(25),
        ]);
    }

    public function show(User $agent): View
    {
        abort_unless($agent->isAgent(), 404);

        return view('admin.agents.show', [
            'agent' => $agent->load('agentProfile'),
            'display' => $agent->agentDisplay ?? new AgentDisplaySetting,
        ]);
    }

    /** Which details show on the website, per agent (DEC-019, DEC-086). */
    public function updateDisplay(Request $request, User $agent): RedirectResponse
    {
        abort_unless($agent->isAgent(), 404);
        $values = [];
        foreach (array_keys(AgentDisplaySetting::FIELDS) as $field) {
            $values[$field] = $request->boolean($field);
        }
        $agent->agentDisplay()->updateOrCreate([], $values);
        ActivityLog::record($request->user(), 'agent.display_updated', $agent, $values);

        return back()->with('status', 'Website details updated.');
    }

    /** Suspended agents can't sign in; their listings are hidden, not deleted (enforced with listings, B5). */
    /** Admins edit an agent's public details (B15, DEC-117). */
    public function updateDetails(Request $request, User $agent): RedirectResponse
    {
        abort_unless($agent->isAgent(), 404);
        AgentDetails::update($request, $agent, $request->user());

        return back()->with('status', 'Agent details saved. The changes are on the website now.');
    }

    public function suspend(Request $request, User $agent): RedirectResponse
    {
        return $this->setStatus($request, $agent, 'suspended', 'Agent suspended. They can no longer sign in, and their listings will be hidden.');
    }

    public function reactivate(Request $request, User $agent): RedirectResponse
    {
        return $this->setStatus($request, $agent, 'active', 'Agent reactivated.');
    }

    private function setStatus(Request $request, User $agent, string $status, string $message): RedirectResponse
    {
        abort_unless($agent->isAgent(), 404);
        $agent->status = $status;
        $agent->save();
        ActivityLog::record($request->user(), $status === 'active' ? 'agent.reactivated' : 'agent.suspended', $agent);

        return back()->with('status', $message);
    }
}
