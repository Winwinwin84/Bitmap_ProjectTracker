<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Retires the per-project TeamUser roster in favour of real staff accounts
 * (provisioned from Staff Hub) and replaces the JSON array columns on tasks
 * with proper pivot tables.
 *
 * Existing task assignments are migrated: each TeamUser id referenced by a
 * task is matched to a User account by e-mail (preferred) or name. Anything
 * that cannot be matched is dropped; the team_users rows are kept as
 * team_users_archived so nothing is lost.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_assignees', function (Blueprint $table) {
            $table->string('task_id');
            $table->unsignedBigInteger('user_id');
            $table->primary(['task_id', 'user_id']);
            $table->foreign('task_id')->references('id')->on('tasks')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('task_groups', function (Blueprint $table) {
            $table->string('task_id');
            $table->string('group_id');
            $table->primary(['task_id', 'group_id']);
            $table->foreign('task_id')->references('id')->on('tasks')->cascadeOnDelete();
            $table->foreign('group_id')->references('id')->on('groups')->cascadeOnDelete();
        });

        Schema::create('task_dependencies', function (Blueprint $table) {
            $table->string('task_id');
            $table->string('depends_on_id');
            $table->primary(['task_id', 'depends_on_id']);
            $table->foreign('task_id')->references('id')->on('tasks')->cascadeOnDelete();
            $table->foreign('depends_on_id')->references('id')->on('tasks')->cascadeOnDelete();
        });

        Schema::create('task_attachments', function (Blueprint $table) {
            $table->string('task_id');
            $table->string('attachment_id');
            $table->primary(['task_id', 'attachment_id']);
            $table->foreign('task_id')->references('id')->on('tasks')->cascadeOnDelete();
            $table->foreign('attachment_id')->references('id')->on('attachments')->cascadeOnDelete();
        });

        $this->backfillPivots();

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn(['assignee_ids', 'group_ids', 'dependencies', 'attachment_ids']);
        });

        // Keep the old roster for safety, but it is no longer used by the app.
        Schema::rename('team_users', 'team_users_archived');
    }

    public function down(): void
    {
        Schema::rename('team_users_archived', 'team_users');

        Schema::table('tasks', function (Blueprint $table) {
            $table->json('assignee_ids')->nullable();
            $table->json('group_ids')->nullable();
            $table->json('dependencies')->nullable();
            $table->json('attachment_ids')->nullable();
        });

        foreach (['assignee_ids' => 'task_assignees', 'group_ids' => 'task_groups', 'dependencies' => 'task_dependencies', 'attachment_ids' => 'task_attachments'] as $column => $pivot) {
            $rows = DB::table($pivot)->get()->groupBy('task_id');
            foreach ($rows as $taskId => $group) {
                $key = $column === 'assignee_ids' ? 'user_id' : ($column === 'dependencies' ? 'depends_on_id' : ($column === 'attachment_ids' ? 'attachment_id' : 'group_id'));
                DB::table('tasks')->where('id', $taskId)->update([
                    $column => json_encode($group->pluck($key)->all()),
                ]);
            }
        }

        Schema::dropIfExists('task_attachments');
        Schema::dropIfExists('task_dependencies');
        Schema::dropIfExists('task_groups');
        Schema::dropIfExists('task_assignees');
    }

    private function backfillPivots(): void
    {
        $users = DB::table('users')->get();
        $teamUsers = Schema::hasTable('team_users') ? DB::table('team_users')->get()->keyBy('id') : collect();
        $groupIds = DB::table('groups')->pluck('id')->all();
        $taskIds = DB::table('tasks')->pluck('id')->all();
        $attachmentIds = DB::table('attachments')->pluck('id')->all();

        $matchUser = function (?string $teamUserId) use ($teamUsers, $users) {
            $teamUser = $teamUsers->get($teamUserId);
            if (! $teamUser) {
                return null;
            }

            $email = trim((string) ($teamUser->email ?? ''));
            if ($email !== '') {
                $match = $users->first(fn ($u) => strcasecmp((string) $u->email, $email) === 0);
                if ($match) {
                    return $match->id;
                }
            }

            $match = $users->first(fn ($u) => strcasecmp((string) $u->name, trim((string) $teamUser->name)) === 0);

            return $match?->id;
        };

        $inserts = ['task_assignees' => [], 'task_groups' => [], 'task_dependencies' => [], 'task_attachments' => []];

        foreach (DB::table('tasks')->get() as $task) {
            foreach ($this->json($task->assignee_ids ?? null) as $teamUserId) {
                if ($userId = $matchUser($teamUserId)) {
                    $inserts['task_assignees'][] = ['task_id' => $task->id, 'user_id' => $userId];
                }
            }
            foreach ($this->json($task->group_ids ?? null) as $groupId) {
                if (in_array($groupId, $groupIds, true)) {
                    $inserts['task_groups'][] = ['task_id' => $task->id, 'group_id' => $groupId];
                }
            }
            foreach ($this->json($task->dependencies ?? null) as $depId) {
                if (in_array($depId, $taskIds, true) && $depId !== $task->id) {
                    $inserts['task_dependencies'][] = ['task_id' => $task->id, 'depends_on_id' => $depId];
                }
            }
            foreach ($this->json($task->attachment_ids ?? null) as $attachmentId) {
                if (in_array($attachmentId, $attachmentIds, true)) {
                    $inserts['task_attachments'][] = ['task_id' => $task->id, 'attachment_id' => $attachmentId];
                }
            }
        }

        foreach ($inserts as $table => $rows) {
            if ($rows !== []) {
                // De-duplicate composite-key rows before inserting.
                $unique = [];
                foreach ($rows as $row) {
                    $unique[implode('|', $row)] = $row;
                }
                DB::table($table)->insert(array_values($unique));
            }
        }
    }

    private function json(?string $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }
        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : [];
    }
};
