<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\Comment;
use App\Models\Group;
use App\Models\Phase;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Imports a project snapshot (the JSON produced by the Export button) into
 * the tracker database. Idempotent: re-importing the same file upserts the
 * same rows.
 */
class ProjectImportService
{
    public function import(array $data): Project
    {
        $project = Project::updateOrCreate(
            ['id' => $data['id'] ?? ('project-'.Str::uuid())],
            [
                'name' => $data['name'] ?? 'Bitmap Project Tracker',
                'customer' => $data['customer'] ?? '',
                'project_manager' => $data['projectManager'] ?? 'Project Manager',
                'start_date' => $data['startDate'] ?? date('Y-m-d'),
                'end_date' => $data['endDate'] ?? date('Y-m-d', strtotime('+3 months')),
                'settings' => $data['settings'] ?? ['autoSave' => true],
            ]
        );

        foreach ($data['groups'] ?? [] as $g) {
            Group::updateOrCreate(
                ['id' => $g['id'], 'project_id' => $project->id],
                ['name' => $g['name']]
            );
        }

        foreach ($data['phases'] ?? [] as $p) {
            Phase::updateOrCreate(
                ['id' => $p['id'], 'project_id' => $project->id],
                [
                    'name' => $p['name'],
                    'description' => $p['description'] ?? '',
                    'order' => $p['order'] ?? 1,
                    'start_date' => $p['startDate'] ?? null,
                    'due_date' => $p['dueDate'] ?? null,
                ]
            );
        }

        // Staff accounts come from Staff Hub; snapshots only reference them.
        foreach ($data['tasks'] ?? [] as $t) {
            $task = Task::updateOrCreate(
                ['id' => $t['id'], 'project_id' => $project->id],
                [
                    'phase_id' => $t['phaseId'],
                    'parent_id' => $t['parentId'] ?? null,
                    'title' => $t['title'],
                    'description' => $t['description'] ?? '',
                    'start_date' => $t['startDate'] ?? null,
                    'due_date' => $t['dueDate'] ?? null,
                    'duration_days' => $t['durationDays'] ?? 0,
                    'status' => $t['status'] ?? 'Not Started',
                    'progress' => $t['progress'] ?? 0,
                    'priority' => $t['priority'] ?? 'Medium',
                    'is_milestone' => $t['isMilestone'] ?? false,
                    'milestone_label' => $t['milestoneLabel'] ?? null,
                    'internal_notes' => $t['internalNotes'] ?? null,
                ]
            );

            $task->assignees()->sync($this->existingUsers($t['assigneeIds'] ?? []));
            $task->assignedGroups()->sync(
                collect($t['groupIds'] ?? [])->filter(fn ($id) => Group::whereKey($id)->exists())->all()
            );
            $task->dependencies()->sync(
                collect($t['dependencies'] ?? [])->filter(fn ($id) => Task::whereKey($id)->exists())->all()
            );
            $task->attachments()->sync(
                collect($t['attachmentIds'] ?? [])->filter(fn ($id) => Attachment::whereKey($id)->exists())->all()
            );
        }

        foreach ($data['comments'] ?? [] as $c) {
            Comment::updateOrCreate(
                ['id' => $c['id'], 'project_id' => $project->id],
                [
                    'task_id' => $c['taskId'] ?? null,
                    'author' => $c['author'] ?? 'Coordinator',
                    'text' => $c['text'] ?? '',
                    'type' => $c['type'] ?? 'Progress',
                ]
            );
        }

        foreach ($data['attachmentRegistry'] ?? [] as $a) {
            Attachment::updateOrCreate(
                ['id' => $a['id'], 'project_id' => $project->id],
                [
                    'file_name' => $a['fileName'] ?? 'file',
                    'stored_path' => $a['storedPath'] ?? '',
                    'file_size' => $a['fileSize'] ?? 0,
                    'mime_type' => $a['mimeType'] ?? 'application/octet-stream',
                    'uploaded_date' => $a['uploadedDate'] ?? now()->toIso8601String(),
                    'notes' => $a['notes'] ?? '',
                    'added_by' => $a['addedBy'] ?? '',
                ]
            );
        }

        return $project;
    }

    /**
     * Snapshot assignee references may be numeric user ids (current exports)
     * or legacy free-text roster names; unknown references are skipped.
     */
    private function existingUsers(array $ids): array
    {
        $result = [];
        foreach ($ids as $ref) {
            if (is_numeric($ref)) {
                if (User::whereKey($ref)->exists()) {
                    $result[] = (int) $ref;
                }

                continue;
            }

            $match = User::where('name', $ref)->orWhere('email', $ref)->first();
            if ($match) {
                $result[] = $match->id;
            }
        }

        return array_values(array_unique($result));
    }
}
