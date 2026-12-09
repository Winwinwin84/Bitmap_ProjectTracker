<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\SharedTicket;
use App\Models\User;
use App\Services\ProjectImportService;
use App\Services\ProjectService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function __construct(protected ProjectService $projectService) {}

    public function index(Request $request)
    {
        $project = $this->projectService->getActiveProject();
        $project->load(['phases', 'groups', 'tasks.assignees', 'tasks.assignedGroups', 'tasks.attachments', 'comments', 'attachments']);

        $tab = $request->query('tab', 'dashboard');
        $stats = $this->projectService->computeStats($project);
        $allProjects = Project::orderBy('created_at')->get();

        // Sorting tasks hierarchically
        $tasks = $project->tasks->map(function ($task) {
            // Expose pivot relations in the shape the task-modal JS expects.
            $task->setAttribute('assignee_ids', $task->assignees->pluck('id')->map(fn ($id) => (string) $id)->all());
            $task->setAttribute('group_ids', $task->assignedGroups->pluck('id')->all());
            $task->setAttribute('attachment_ids', $task->attachments->pluck('id')->all());

            return $task;
        });
        $phases = $project->phases;
        $groups = $project->groups;
        $users = User::where('active', true)->orderBy('name')->get();
        $comments = $project->comments;
        $attachments = $project->attachments;

        // Support-side activity from the ticketing system (read-only).
        // Only available when this plan is linked to a registry project.
        $supportTickets = null;
        if ($project->ticketing_project_id) {
            try {
                $base = SharedTicket::query()->where('project_id', $project->ticketing_project_id);
                $supportTickets = [
                    'open' => (clone $base)->where('status', 'Open')->count(),
                    'inProgress' => (clone $base)->where('status', 'In Progress')->count(),
                    'pendingCustomer' => (clone $base)->where('status', 'Pending Customer')->count(),
                    'resolved' => (clone $base)->whereIn('status', ['Resolved', 'Closed'])->count(),
                    'total' => (clone $base)->count(),
                    'recent' => (clone $base)->orderByDesc('issued_at')->limit(5)->get(),
                ];
            } catch (\Throwable $e) {
                $supportTickets = null;
            }
        }

        // Live status of tickets referenced by linked tasks (for the
        // "ticket open" badge). Best-effort: empty map if ticketing is down.
        $ticketStatuses = [];
        try {
            $ticketIds = $tasks->pluck('source_ticket_id')->filter()->unique()->all();
            if (! empty($ticketIds)) {
                $ticketStatuses = SharedTicket::query()->whereIn('id', $ticketIds)->pluck('status', 'id')->all();
            }
        } catch (\Throwable $e) {
            $ticketStatuses = [];
        }

        return view('tracker', compact(
            'project',
            'allProjects',
            'tab',
            'stats',
            'tasks',
            'phases',
            'groups',
            'users',
            'comments',
            'attachments',
            'supportTickets',
            'ticketStatuses'
        ));
    }

    public function update(Request $request)
    {
        $project = $this->projectService->getActiveProject();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'customer' => 'nullable|string|max:255',
            'project_manager' => 'nullable|string|max:255',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
        ]);

        $project->update($validated);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'project' => $project]);
        }

        return redirect()->route('project.index', ['tab' => 'setup'])->with('success', 'Project details updated successfully.');
    }

    public function exportJson()
    {
        $project = $this->projectService->getActiveProject();
        $data = $this->projectService->exportToJson($project);

        $fileName = 'project_data_'.date('Ymd_His').'.json';

        return response()->json($data, 200, [
            'Content-Disposition' => 'attachment; filename="'.$fileName.'"',
        ]);
    }

    public function importJson(Request $request)
    {
        $request->validate([
            'json_file' => 'required|file',
        ]);

        $content = file_get_contents($request->file('json_file')->getRealPath());
        $data = json_decode($content, true);

        if (! $data || ! isset($data['name'])) {
            return back()->with('error', 'Invalid project JSON format.');
        }

        // Upsert the snapshot's records through the import service.
        app(ProjectImportService::class)->import($data);

        return redirect()->route('project.index')->with('success', 'Project imported successfully.');
    }

    public function newFromTemplate()
    {
        $seeder = new DatabaseSeeder;
        $seeder->seedDefaultTemplate();

        return redirect()->route('project.index', ['tab' => 'setup'])->with('success', 'Created project from automation template.');
    }
}
