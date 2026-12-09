<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Internal endpoint used by the ticketing system to raise a delivery task
 * from a support ticket. Guarded by the shared SSO secret (same secret both
 * stacks already have), not by a session — it is a server-to-server call.
 */
class TicketTaskController extends Controller
{
    public function store(Request $request)
    {
        $secret = (string) config('sso.secret');
        if ($secret === '' || ! hash_equals($secret, (string) $request->header('X-Internal-Token'))) {
            return response()->json(['error' => 'Invalid internal token.'], 401);
        }

        $validated = $request->validate([
            'ticketing_project_id' => 'required|integer',
            'ticket_id' => 'required|integer',
            'ticket_no' => 'required|string|max:64',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'created_by' => 'nullable|string|max:255',
        ]);

        $project = Project::where('ticketing_project_id', $validated['ticketing_project_id'])->first();
        if (! $project) {
            return response()->json(['error' => 'No tracker plan is linked to this ticketing project.'], 404);
        }

        // Idempotent: one task per ticket per plan.
        $existing = Task::where('project_id', $project->id)
            ->where('source_ticket_id', $validated['ticket_id'])
            ->first();
        if ($existing) {
            return response()->json([
                'success' => true,
                'existing' => true,
                'task_id' => $existing->id,
                'url' => route('project.index', ['tab' => 'tasks']),
            ]);
        }

        $phases = $project->phases()->orderBy('order')->get();
        if ($phases->isEmpty()) {
            return response()->json(['error' => 'The linked plan has no phases to file the task under.'], 422);
        }

        // File under the phase currently in date range, else the next upcoming, else the last.
        $today = date('Y-m-d');
        $phase = $phases->first(fn ($p) => $p->start_date <= $today && $p->due_date >= $today)
            ?? $phases->first(fn ($p) => $p->due_date >= $today)
            ?? $phases->last();

        $task = Task::create([
            'id' => 'task-'.Str::uuid(),
            'project_id' => $project->id,
            'phase_id' => $phase->id,
            'title' => '['.$validated['ticket_no'].'] '.Str::limit($validated['title'], 220),
            'description' => $validated['description'] ?? '',
            'start_date' => $today,
            'due_date' => date('Y-m-d', strtotime('+5 days')),
            'duration_days' => 5,
            'status' => 'Not Started',
            'progress' => 0,
            'priority' => 'Medium',
            'is_milestone' => false,
            'source_ticket_id' => $validated['ticket_id'],
            'source_ticket_no' => $validated['ticket_no'],
        ]);

        if (! empty($validated['created_by'])) {
            $user = User::where('username', $validated['created_by'])->where('active', true)->first();
            if ($user) {
                $task->assignees()->sync([$user->id]);
            }
        }

        return response()->json([
            'success' => true,
            'existing' => false,
            'task_id' => $task->id,
            'url' => route('project.index', ['tab' => 'tasks']),
        ]);
    }

    /**
     * GET lookup used by the ticketing page to show whether a delivery task
     * already exists for a ticket. Same internal-token guard as store().
     */
    public function show(Request $request)
    {
        $secret = (string) config('sso.secret');
        if ($secret === '' || ! hash_equals($secret, (string) $request->header('X-Internal-Token'))) {
            return response()->json(['error' => 'Invalid internal token.'], 401);
        }

        $validated = $request->validate([
            'ticketing_project_id' => 'required|integer',
            'ticket_id' => 'required|integer',
        ]);

        $project = Project::where('ticketing_project_id', $validated['ticketing_project_id'])->first();
        if (! $project) {
            return response()->json(['exists' => false]);
        }

        $task = Task::where('project_id', $project->id)
            ->where('source_ticket_id', $validated['ticket_id'])
            ->first();

        if (! $task) {
            return response()->json(['exists' => false]);
        }

        return response()->json([
            'exists' => true,
            'task_id' => $task->id,
            'title' => $task->title,
            'status' => $task->status,
            'progress' => (int) $task->progress,
            'url' => route('project.index', ['tab' => 'tasks']),
        ]);
    }
}
