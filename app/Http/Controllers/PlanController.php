<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\SharedProject;
use App\Services\ProjectService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Multi-project support: switch between tracked plans and create a new
 * plan from a customer project in the shared registry.
 */
class PlanController extends Controller
{
    public function __construct(protected ProjectService $projectService) {}

    /**
     * "Your Projects" landing page: one card per tracked plan with
     * progress, shown right after login.
     */
    public function index()
    {
        $plans = Project::orderBy('created_at')->get()->map(function (Project $project) {
            $stats = $this->projectService->computeStats($project);

            return (object) [
                'project' => $project,
                'progress' => $stats['overallProgress'],
                'totalTasks' => $stats['totalTasks'],
                'completedTasks' => $stats['completedTasks'],
                'blockedTasks' => $stats['blockedTasks'],
            ];
        });

        return view('plans.index', compact('plans'));
    }

    public function switch(Request $request, string $id): RedirectResponse
    {
        $project = Project::findOrFail($id);
        $request->session()->put('active_project_id', $project->id);

        return redirect()->route('project.index');
    }

    public function create()
    {
        $trackedIds = Project::whereNotNull('ticketing_project_id')->pluck('ticketing_project_id')->all();
        $sharedProjects = SharedProject::with('company')->orderBy('name')->get()
            ->map(fn (SharedProject $p) => (object) [
                'id' => $p->id,
                'name' => $p->name,
                'company' => $p->company?->name ?? '—',
                'tracked' => in_array($p->id, $trackedIds, true),
            ]);

        return view('plans.create', compact('sharedProjects'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ticketing_project_id' => ['required', 'integer', 'exists:ticketing.projects,id'],
        ]);

        $shared = SharedProject::with('company')->findOrFail($data['ticketing_project_id']);

        $existing = Project::where('ticketing_project_id', $shared->id)->first();
        if ($existing) {
            $request->session()->put('active_project_id', $existing->id);

            return redirect()->route('project.index')->with('success', "Switched to the existing plan for \"{$shared->name}\".");
        }

        $project = $this->projectService->createPlanFor($shared);
        $request->session()->put('active_project_id', $project->id);

        return redirect()->route('project.index', ['tab' => 'setup'])
            ->with('success', "Plan created for \"{$shared->name}\" ({$shared->company?->name}). Add phases and tasks to get started.");
    }
}
