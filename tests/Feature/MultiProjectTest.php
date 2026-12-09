<?php

namespace Tests\Feature;

use App\Models\Phase;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MultiProjectTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
        $this->seed(DatabaseSeeder::class);
        $this->createTicketingSchema();
    }

    public function test_plan_is_created_from_a_shared_project_with_default_phases(): void
    {
        $companyId = $this->addCompany('Acme');
        $projectId = $this->addProject($companyId, 'Conveyor Line 3');

        $response = $this->post('/plans', ['ticketing_project_id' => $projectId]);

        $response->assertRedirect(route('project.index', ['tab' => 'setup']));

        $plan = Project::where('ticketing_project_id', $projectId)->firstOrFail();
        $this->assertSame('Conveyor Line 3', $plan->name);
        $this->assertSame('Acme', $plan->customer);
        $this->assertSame(6, Phase::where('project_id', $plan->id)->count());
    }

    public function test_creating_a_plan_twice_switches_to_the_existing_plan(): void
    {
        $companyId = $this->addCompany('Acme');
        $projectId = $this->addProject($companyId, 'Conveyor Line 3');

        $this->post('/plans', ['ticketing_project_id' => $projectId]);
        $this->post('/plans', ['ticketing_project_id' => $projectId]);

        $this->assertSame(1, Project::where('ticketing_project_id', $projectId)->count());
    }

    public function test_active_project_can_be_switched(): void
    {
        $seeded = Project::first();

        $companyId = $this->addCompany('Acme');
        $projectId = $this->addProject($companyId, 'Conveyor Line 3');
        $this->post('/plans', ['ticketing_project_id' => $projectId]);

        $plan = Project::where('ticketing_project_id', $projectId)->firstOrFail();

        $this->get("/plans/switch/{$plan->id}")->assertRedirect(route('project.index'));
        $this->get('/tracker')->assertSee($plan->name);

        $this->get("/plans/switch/{$seeded->id}")->assertRedirect(route('project.index'));
        $this->get('/tracker')->assertSee($seeded->name);
    }

    public function test_plans_picker_lists_tracked_plans(): void
    {
        $this->get('/')->assertOk()->assertSee(Project::firstOrFail()->name);
    }

    private function addCompany(string $name): int
    {
        DB::connection('ticketing')->table('companies')->insert(['name' => $name]);

        return DB::connection('ticketing')->table('companies')->where('name', $name)->value('id');
    }

    private function addProject(int $companyId, string $name): int
    {
        DB::connection('ticketing')->table('projects')->insert(['company_id' => $companyId, 'name' => $name]);

        return DB::connection('ticketing')->table('projects')->where('name', $name)->value('id');
    }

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
        });
    }
}
