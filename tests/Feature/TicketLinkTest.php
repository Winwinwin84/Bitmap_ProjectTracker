<?php

namespace Tests\Feature;

use App\Models\Phase;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TicketLinkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['sso.secret' => 'test-internal-secret']);
        $this->createTicketingSchema();
    }

    public function test_dashboard_shows_support_activity_for_linked_project(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $project = $this->makeLinkedProject();
        $ticketId = DB::connection('ticketing')->table('tickets')->insertGetId([
            'ticket_no' => 'TKT-2026-0001',
            'project_id' => $project->ticketing_project_id,
            'company_id' => 1,
            'title' => 'Reject arm jamming',
            'status' => 'Open',
            'issued_at' => now(),
        ], 'id');

        $this->get('/tracker?tab=dashboard')
            ->assertOk()
            ->assertSee('Support Activity')
            ->assertSee('TKT-2026-0001')
            ->assertSee('Reject arm jamming');
    }

    public function test_dashboard_hides_support_activity_when_plan_not_linked(): void
    {
        $this->actingAs(User::factory()->create());
        $this->makeLinkedProject(linked: false);

        $this->get('/tracker?tab=dashboard')
            ->assertOk()
            ->assertDontSee('Support Activity');
    }

    public function test_create_task_endpoint_rejects_bad_token(): void
    {
        $this->postJson('/api/tickets/create-task', [], [
            'X-Internal-Token' => 'wrong',
        ])->assertStatus(401);
    }

    public function test_create_task_endpoint_creates_task_in_linked_plan(): void
    {
        $project = $this->makeLinkedProject();
        $user = User::factory()->create(['username' => 'Bitmap_Pen', 'active' => true]);

        $res = $this->postJson('/api/tickets/create-task', [
            'ticketing_project_id' => $project->ticketing_project_id,
            'ticket_id' => 42,
            'ticket_no' => 'TKT-2026-0042',
            'title' => 'Camera keeps losing focus on line 3',
            'description' => 'Customer reports blur every ~10 min.',
            'created_by' => 'Bitmap_Pen',
        ], ['X-Internal-Token' => 'test-internal-secret']);

        $res->assertOk()->assertJson(['success' => true, 'existing' => false]);

        $this->assertDatabaseHas('tasks', [
            'project_id' => $project->id,
            'source_ticket_id' => 42,
            'source_ticket_no' => 'TKT-2026-0042',
        ]);
        $this->assertDatabaseHas('task_assignees', ['user_id' => $user->id]);
    }

    public function test_create_task_endpoint_is_idempotent_per_ticket(): void
    {
        $project = $this->makeLinkedProject();
        $payload = [
            'ticketing_project_id' => $project->ticketing_project_id,
            'ticket_id' => 7,
            'ticket_no' => 'TKT-2026-0007',
            'title' => 'Duplicate check',
        ];
        $headers = ['X-Internal-Token' => 'test-internal-secret'];

        $this->postJson('/api/tickets/create-task', $payload, $headers)->assertOk();
        $second = $this->postJson('/api/tickets/create-task', $payload, $headers);

        $second->assertOk()->assertJson(['existing' => true]);
        $this->assertSame(1, $project->tasks()->where('source_ticket_id', 7)->count());
    }

    public function test_create_task_endpoint_404s_for_unlinked_project(): void
    {
        $this->makeLinkedProject(linked: false);

        $this->postJson('/api/tickets/create-task', [
            'ticketing_project_id' => 999,
            'ticket_id' => 1,
            'ticket_no' => 'TKT-2026-0001',
            'title' => 'Orphan ticket',
        ], ['X-Internal-Token' => 'test-internal-secret'])->assertStatus(404);
    }

    public function test_completing_linked_task_logs_internal_note_on_ticket(): void
    {
        $this->actingAs(User::factory()->create());
        $project = $this->makeLinkedProject();

        $task = Task::create([
            'id' => 'task-t1',
            'project_id' => $project->id,
            'phase_id' => 'phase-1',
            'title' => 'Fix camera focus',
            'status' => 'In Progress',
            'progress' => 50,
            'source_ticket_id' => 55,
            'source_ticket_no' => 'TKT-2026-0055',
        ]);

        $this->patchJson("/tasks/{$task->id}/status", ['status' => 'Completed'])->assertOk();

        $this->assertSame(1, DB::connection('ticketing')->table('work_logs')
            ->where('ticket_id', 55)->where('action', 'Tracker Task')->count());

        // Re-saving as Completed must not spam the ticket again.
        $this->patchJson("/tasks/{$task->id}/status", ['status' => 'Completed'])->assertOk();
        $this->assertSame(1, DB::connection('ticketing')->table('work_logs')
            ->where('ticket_id', 55)->where('action', 'Tracker Task')->count());
    }

    public function test_task_row_shows_open_ticket_badge(): void
    {
        $this->actingAs(User::factory()->create());
        $project = $this->makeLinkedProject();

        $ticketId = DB::connection('ticketing')->table('tickets')->insertGetId([
            'ticket_no' => 'TKT-2026-0060',
            'project_id' => $project->ticketing_project_id,
            'company_id' => 1,
            'title' => 'Jam on infeed',
            'status' => 'In Progress',
            'issued_at' => now(),
        ], 'id');

        Task::create([
            'id' => 'task-t2',
            'project_id' => $project->id,
            'phase_id' => 'phase-1',
            'title' => 'Rework infeed sensor',
            'status' => 'In Progress',
            'source_ticket_id' => $ticketId,
            'source_ticket_no' => 'TKT-2026-0060',
        ]);

        $this->get('/tracker?tab=tasks')
            ->assertOk()
            ->assertSee('TKT-2026-0060')
            ->assertSee('ticket In Progress');
    }

    private function makeLinkedProject(bool $linked = true): Project
    {
        $ticketingProjectId = null;
        if ($linked) {
            $ticketingProjectId = DB::connection('ticketing')->table('projects')->insertGetId([
                'company_id' => 1,
                'name' => 'Cartoning Line 3',
                'description' => '',
            ], 'id');
        }

        $project = Project::create([
            'id' => 'project-linked',
            'name' => 'Cartoning Line 3',
            'ticketing_project_id' => $ticketingProjectId,
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
        ]);

        Phase::create([
            'id' => 'phase-1',
            'project_id' => $project->id,
            'name' => 'Build',
            'order' => 1,
            'start_date' => now()->subMonth()->toDateString(),
            'due_date' => now()->addMonth()->toDateString(),
        ]);

        return $project;
    }

    /**
     * Minimal copy of the ticketing schema on the second (ticketing) connection.
     */
    private function createTicketingSchema(): void
    {
        Schema::connection('ticketing')->create('companies', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name')->unique();
        });
        Schema::connection('ticketing')->create('projects', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('company_id');
            $t->string('name');
            $t->text('description')->default('');
            $t->unique(['company_id', 'name']);
        });
        Schema::connection('ticketing')->create('tickets', function (Blueprint $t) {
            $t->increments('id');
            $t->string('ticket_no')->unique();
            $t->unsignedInteger('project_id');
            $t->unsignedInteger('company_id');
            $t->string('title');
            $t->string('status')->default('Open');
            $t->timestamp('issued_at')->nullable();
        });
        Schema::connection('ticketing')->create('work_logs', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('ticket_id');
            $t->unsignedInteger('author_id')->nullable();
            $t->string('action')->default('Work Done');
            $t->text('work_done')->default('');
            $t->text('internal_note')->default('');
            $t->string('visibility')->default('customer');
            $t->timestamp('created_at')->nullable();
        });
    }
}
