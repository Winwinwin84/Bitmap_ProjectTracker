<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\Phase;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private Project $project;

    private User $authUser;

    private User $assignee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->authUser = User::factory()->create();
        $this->actingAs($this->authUser);
        $this->seed(DatabaseSeeder::class);

        $this->project = Project::firstOrFail();
        $this->assignee = User::factory()->create(['name' => 'Pen Lim']);
    }

    public function test_task_store_syncs_assignees_to_the_pivot(): void
    {
        $phase = Phase::where('project_id', $this->project->id)->firstOrFail();
        $group = Group::create(['id' => 'group-vision-x', 'project_id' => $this->project->id, 'name' => 'Vision']);

        $this->post('/tasks', [
            'phase_id' => $phase->id,
            'title' => 'Build HMI screens',
            'assignee_ids' => [$this->assignee->id],
            'group_ids' => ['group-vision-x'],
        ])->assertSessionHasNoErrors();

        $task = Task::where('title', 'Build HMI screens')->firstOrFail();
        $this->assertTrue($task->assignees->contains($this->assignee->id));
        $this->assertTrue($task->assignedGroups->contains('id', 'group-vision-x'));
    }

    public function test_assignee_must_be_a_real_account(): void
    {
        $phase = Phase::where('project_id', $this->project->id)->firstOrFail();

        $this->post('/tasks', [
            'phase_id' => $phase->id,
            'title' => 'Ghost assignee',
            'assignee_ids' => [999999],
        ])->assertSessionHasErrors('assignee_ids.0');
    }

    public function test_reassigning_a_task_replaces_the_previous_assignees(): void
    {
        $phase = Phase::where('project_id', $this->project->id)->firstOrFail();
        $other = User::factory()->create();

        $this->post('/tasks', [
            'phase_id' => $phase->id,
            'id' => 'task-fixed-id',
            'title' => 'Wire control panel',
            'assignee_ids' => [$this->assignee->id],
        ]);

        $this->post('/tasks', [
            'phase_id' => $phase->id,
            'id' => 'task-fixed-id',
            'title' => 'Wire control panel',
            'assignee_ids' => [$other->id],
        ]);

        $task = Task::findOrFail('task-fixed-id');
        $this->assertSame([$other->id], $task->assignees->pluck('id')->all());
    }

    public function test_setup_tab_lists_staff_accounts(): void
    {
        $this->get('/tracker?tab=setup')
            ->assertOk()
            ->assertSee('Pen Lim');
    }

    public function test_comments_default_to_the_signed_in_staff_name(): void
    {
        $this->post('/comments', [
            'text' => 'Panel arrived on site.',
            'type' => 'Progress',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('comments', ['author' => $this->authUser->name]);
    }
}
