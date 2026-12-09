<?php

namespace Tests\Feature;

use App\Models\Phase;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_task_store_rejects_unknown_phase(): void
    {
        $this->makePlan('plan-a', 'phase-a');

        $this->post('/tasks', [
            'phase_id' => 'phase-does-not-exist',
            'title' => 'Ghost phase task',
        ])->assertSessionHasErrors('phase_id');

        $this->assertDatabaseMissing('tasks', ['title' => 'Ghost phase task']);
    }

    public function test_task_store_rejects_phase_from_another_plan(): void
    {
        $this->makePlan('plan-a', 'phase-a');
        $this->makePlan('plan-b', 'phase-b');

        // plan-a is the active plan (first project), so phase-b is not valid here.
        $this->post('/tasks', [
            'phase_id' => 'phase-b',
            'title' => 'Misfiled task',
        ])->assertSessionHasErrors('phase_id');

        $this->assertDatabaseMissing('tasks', ['title' => 'Misfiled task']);
    }

    public function test_task_store_rejects_parent_from_another_plan(): void
    {
        $this->makePlan('plan-a', 'phase-a');
        $this->makePlan('plan-b', 'phase-b');
        $this->makeTask('task-b1', 'plan-b', 'phase-b');

        $this->post('/tasks', [
            'phase_id' => 'phase-a',
            'parent_id' => 'task-b1',
            'title' => 'Cross-plan subtask',
        ])->assertSessionHasErrors('parent_id');
    }

    public function test_task_store_rejects_self_parent(): void
    {
        $this->makePlan('plan-a', 'phase-a');
        $this->makeTask('task-a1', 'plan-a', 'phase-a');

        $this->post('/tasks', [
            'id' => 'task-a1',
            'phase_id' => 'phase-a',
            'parent_id' => 'task-a1',
            'title' => 'Ouroboros',
        ])->assertSessionHasErrors('parent_id');
    }

    public function test_task_store_cannot_move_a_task_into_another_plan(): void
    {
        $this->makePlan('plan-a', 'phase-a');
        $this->makePlan('plan-b', 'phase-b');
        $this->makeTask('task-b2', 'plan-b', 'phase-b');

        // plan-a is active; posting plan-b's task id must not steal it.
        $this->post('/tasks', [
            'id' => 'task-b2',
            'phase_id' => 'phase-a',
            'title' => 'Hijacked task',
        ])->assertSessionHasErrors('id');

        $this->assertDatabaseHas('tasks', ['id' => 'task-b2', 'project_id' => 'plan-b']);
    }

    public function test_quick_status_rejects_unknown_status(): void
    {
        $this->makePlan('plan-a', 'phase-a');
        $this->makeTask('task-a2', 'plan-a', 'phase-a');

        $this->patch('/tasks/task-a2/status', ['status' => 'Half Done'])
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('tasks', ['id' => 'task-a2', 'status' => 'Not Started']);
    }

    public function test_quick_status_still_accepts_a_real_status(): void
    {
        $this->makePlan('plan-a', 'phase-a');
        $this->makeTask('task-a3', 'plan-a', 'phase-a');

        $this->patch('/tasks/task-a3/status', ['status' => 'In Progress'])->assertRedirect();
        $this->assertDatabaseHas('tasks', ['id' => 'task-a3', 'status' => 'In Progress']);
    }

    public function test_task_store_still_accepts_a_valid_task(): void
    {
        $this->makePlan('plan-a', 'phase-a');

        $this->post('/tasks', [
            'phase_id' => 'phase-a',
            'title' => 'Wire the control panel',
            'priority' => 'High',
            'status' => 'Not Started',
            'progress' => 0,
        ])->assertRedirect();

        $this->assertDatabaseHas('tasks', ['title' => 'Wire the control panel', 'project_id' => 'plan-a']);
    }

    private function makePlan(string $id, string $phaseId): Project
    {
        $project = Project::create([
            'id' => $id,
            'name' => ucfirst($id),
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
        ]);

        Phase::create([
            'id' => $phaseId,
            'project_id' => $project->id,
            'name' => 'Build',
            'order' => 1,
            'start_date' => now()->subMonth()->toDateString(),
            'due_date' => now()->addMonth()->toDateString(),
        ]);

        return $project;
    }

    private function makeTask(string $id, string $projectId, string $phaseId): Task
    {
        return Task::create([
            'id' => $id,
            'project_id' => $projectId,
            'phase_id' => $phaseId,
            'title' => 'Existing task',
            'status' => 'Not Started',
            'progress' => 0,
        ]);
    }
}
