<?php

namespace App\Http\Controllers;

use App\Models\SharedTicket;
use App\Models\Task;
use App\Services\ProjectService;
use App\Services\TicketNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TaskController extends Controller
{
    public function __construct(protected ProjectService $projectService) {}

    public function store(Request $request)
    {
        $project = $this->projectService->getActiveProject();

        $validated = $request->validate([
            'id' => 'nullable|string',
            'phase_id' => ['required', 'string', Rule::exists('phases', 'id')->where('project_id', $project->id)],
            'parent_id' => ['nullable', 'string', Rule::exists('tasks', 'id')->where('project_id', $project->id)],
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'assignee_ids' => 'nullable|array',
            'assignee_ids.*' => 'integer|exists:users,id',
            'group_ids' => 'nullable|array',
            'group_ids.*' => 'string|exists:groups,id',
            'start_date' => 'nullable|date',
            'due_date' => 'nullable|date',
            'duration_days' => 'nullable|integer|min:0',
            'status' => ['nullable', Rule::in(Task::STATUSES)],
            'progress' => 'nullable|integer|min:0|max:100',
            'priority' => ['nullable', Rule::in(Task::PRIORITIES)],
            'dependencies' => 'nullable|array',
            'is_milestone' => 'nullable|boolean',
            'milestone_label' => 'nullable|string',
            'internal_notes' => 'nullable|string',
            'source_ticket_id' => 'nullable|integer',
            'source_ticket_no' => 'nullable|string|max:64',
        ]);

        // Resolve the ticketing ticket id from its number when only the
        // number was typed in manually (best-effort; ticketing DB may be down).
        if (! empty($validated['source_ticket_no']) && empty($validated['source_ticket_id'])) {
            try {
                $validated['source_ticket_id'] = SharedTicket::query()
                    ->where('ticket_no', trim($validated['source_ticket_no']))
                    ->value('id');
            } catch (\Throwable $e) {
                $validated['source_ticket_id'] = null;
            }
        }

        $id = $validated['id'] ?? ('task-'.Str::uuid());

        // Saving must never pull a task out of the plan it already belongs to.
        $existing = Task::whereKey($id)->first();
        if ($existing && $existing->project_id !== $project->id) {
            throw ValidationException::withMessages(['id' => 'That task belongs to another plan.']);
        }

        if (! empty($validated['parent_id']) && $validated['parent_id'] === $id) {
            throw ValidationException::withMessages(['parent_id' => 'A task cannot be its own parent.']);
        }

        $isMilestone = $request->boolean('is_milestone');
        $previousStatus = $existing?->status;

        $status = $validated['status'] ?? 'Not Started';
        $progress = (int) ($validated['progress'] ?? 0);
        if ($status === 'Completed' && $progress < 100) {
            $progress = 100;
        } elseif ($progress === 100 && $status !== 'Completed') {
            $status = 'Completed';
        }

        $startDate = $validated['start_date'] ?? date('Y-m-d');
        $duration = (int) ($validated['duration_days'] ?? 1);
        $dueDate = $validated['due_date'] ?? date('Y-m-d', strtotime("+$duration days", strtotime($startDate)));

        if (! empty($validated['start_date']) && ! empty($validated['due_date'])) {
            $calcDuration = (int) round((strtotime($validated['due_date']) - strtotime($validated['start_date'])) / 86400);
            if ($calcDuration >= 0) {
                $duration = $calcDuration;
            }
        }

        $task = Task::updateOrCreate(
            ['id' => $id],
            [
                'project_id' => $project->id,
                'phase_id' => $validated['phase_id'],
                'parent_id' => ! empty($validated['parent_id']) ? $validated['parent_id'] : null,
                'title' => $validated['title'],
                'description' => $validated['description'] ?? '',
                'start_date' => $startDate,
                'due_date' => $dueDate,
                'duration_days' => $duration,
                'status' => $status,
                'progress' => $progress,
                'priority' => $validated['priority'] ?? 'Medium',
                'is_milestone' => $isMilestone,
                'milestone_label' => $validated['milestone_label'] ?? null,
                'internal_notes' => $validated['internal_notes'] ?? null,
                'source_ticket_id' => $validated['source_ticket_id'] ?? null,
                'source_ticket_no' => ! empty($validated['source_ticket_no']) ? trim($validated['source_ticket_no']) : null,
            ]
        );

        $task->assignees()->sync($validated['assignee_ids'] ?? []);
        $task->assignedGroups()->sync($validated['group_ids'] ?? []);

        $dependencies = collect($validated['dependencies'] ?? [])
            ->reject(fn ($depId) => $depId === $task->id)
            ->filter(fn ($depId) => Task::whereKey($depId)->exists())
            ->all();
        $task->dependencies()->sync($dependencies);

        if ($status === 'Completed' && $previousStatus !== 'Completed') {
            TicketNotifier::taskCompleted($task);
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'task' => $task->load(['assignees', 'assignedGroups', 'dependencies'])]);
        }

        return redirect()->back()->with('success', 'Task saved successfully.');
    }

    public function quickStatus(Request $request, string $id)
    {
        $task = Task::findOrFail($id);
        $validated = $request->validate([
            'status' => ['required', Rule::in(Task::STATUSES)],
        ]);
        $status = $validated['status'];
        $wasCompleted = $task->status === 'Completed';

        $task->status = $status;
        if ($status === 'Completed') {
            $task->progress = 100;
        } elseif ($status === 'Not Started') {
            $task->progress = 0;
        } elseif ($status === 'In Progress' && $task->progress === 0) {
            $task->progress = 10;
        }
        $task->save();

        if ($status === 'Completed' && ! $wasCompleted) {
            TicketNotifier::taskCompleted($task);
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'task' => $task]);
        }

        return redirect()->back()->with('success', 'Status updated.');
    }

    public function destroy(string $id)
    {
        $task = Task::findOrFail($id);

        // Reparent children to parent
        Task::where('parent_id', $task->id)->update(['parent_id' => $task->parent_id]);

        $task->delete();

        return redirect()->back()->with('success', 'Task removed.');
    }
}
