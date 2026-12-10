<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\Phase;
use App\Models\Task;
use App\Services\ProjectService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SetupController extends Controller
{
    public function __construct(protected ProjectService $projectService) {}

    public function addPhase(Request $request)
    {
        $project = $this->projectService->getActiveProject();
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'order' => 'nullable|integer',
        ]);

        $maxOrder = Phase::where('project_id', $project->id)->max('order') ?? 0;

        Phase::create([
            'id' => 'phase-'.Str::uuid(),
            'project_id' => $project->id,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? '',
            'order' => $validated['order'] ?? ($maxOrder + 1),
        ]);

        return redirect()->route('project.index', ['tab' => 'setup'])->with('success', 'Phase added.');
    }

    public function deletePhase(string $id)
    {
        $phase = Phase::findOrFail($id);

        // Deleting a phase that still has tasks would strand them: the WBS view
        // groups by phase, so they would silently disappear from the plan.
        $taskCount = Task::where('phase_id', $id)->count();
        if ($taskCount > 0) {
            return redirect()
                ->route('project.index', ['tab' => 'setup'])
                ->with('error', "Cannot delete \"{$phase->name}\": {$taskCount} task(s) are still in this phase. Move or delete them first.");
        }

        $phase->delete();

        return redirect()->route('project.index', ['tab' => 'setup'])->with('success', 'Phase deleted.');
    }

    public function addGroup(Request $request)
    {
        $project = $this->projectService->getActiveProject();
        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        Group::create([
            'id' => 'group-'.Str::uuid(),
            'project_id' => $project->id,
            'name' => $validated['name'],
        ]);

        return redirect()->route('project.index', ['tab' => 'setup'])->with('success', 'Group added.');
    }

    public function deleteGroup(string $id)
    {
        $group = Group::findOrFail($id);

        // Clear the task links first so no dangling pivot rows are left behind.
        DB::table('task_groups')->where('group_id', $id)->delete();
        $group->delete();

        return redirect()->route('project.index', ['tab' => 'setup'])->with('success', 'Group deleted.');
    }
}
