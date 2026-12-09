<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\Phase;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SetupGuardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());

        $this->project = Project::create([
            'id' => 'project-setup',
            'name' => 'Setup Plan',
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
        ]);
    }

    private Project $project;

    public function test_phase_with_tasks_cannot_be_deleted(): void
    {
        $this->makePhase('phase-busy');
        Task::create([
            'id' => 'task-in-phase',
            'project_id' => $this->project->id,
            'phase_id' => 'phase-busy',
            'title' => 'Wire the panel',
            'status' => 'Not Started',
        ]);

        $this->delete('/setup/phases/phase-busy')
            ->assertRedirect(route('project.index', ['tab' => 'setup']))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('phases', ['id' => 'phase-busy']);
        $this->assertDatabaseHas('tasks', ['id' => 'task-in-phase', 'phase_id' => 'phase-busy']);
    }

    public function test_empty_phase_can_be_deleted(): void
    {
        $this->makePhase('phase-empty');

        $this->delete('/setup/phases/phase-empty')
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('phases', ['id' => 'phase-empty']);
    }

    public function test_deleting_a_group_clears_its_task_links(): void
    {
        Group::create(['id' => 'group-plc', 'project_id' => $this->project->id, 'name' => 'PLC Team']);
        $this->makePhase('phase-ok');
        $task = Task::create([
            'id' => 'task-grouped',
            'project_id' => $this->project->id,
            'phase_id' => 'phase-ok',
            'title' => 'PLC logic',
            'status' => 'Not Started',
        ]);
        $task->assignedGroups()->sync(['group-plc']);

        $this->delete('/setup/groups/group-plc')->assertRedirect();

        $this->assertDatabaseMissing('groups', ['id' => 'group-plc']);
        $this->assertSame(0, DB::table('task_groups')->where('group_id', 'group-plc')->count());
        $this->assertDatabaseHas('tasks', ['id' => 'task-grouped']);
    }

    private function makePhase(string $id): Phase
    {
        return Phase::create([
            'id' => $id,
            'project_id' => $this->project->id,
            'name' => 'Phase '.$id,
            'order' => 1,
            'start_date' => now()->subMonth()->toDateString(),
            'due_date' => now()->addMonth()->toDateString(),
        ]);
    }
}
