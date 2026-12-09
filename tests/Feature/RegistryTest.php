<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RegistryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
        $this->createTicketingSchema();
    }

    public function test_customer_can_be_created_and_renamed(): void
    {
        $this->post('/customers', ['name' => 'Acme Manufacturing'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('companies', ['name' => 'Acme Manufacturing'], 'ticketing');

        $company = DB::connection('ticketing')->table('companies')->first();
        $this->patch("/customers/{$company->id}", ['name' => 'Acme Industries'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('companies', ['name' => 'Acme Industries'], 'ticketing');
    }

    public function test_duplicate_customer_name_is_rejected(): void
    {
        $this->post('/customers', ['name' => 'Acme'])->assertSessionHasNoErrors();
        $this->post('/customers', ['name' => 'Acme'])->assertSessionHasErrors('name');
    }

    public function test_project_can_be_created_under_a_customer(): void
    {
        $this->post('/customers', ['name' => 'Acme']);
        $companyId = DB::connection('ticketing')->table('companies')->value('id');

        $this->post('/projects', [
            'company_id' => $companyId,
            'name' => 'Conveyor Line 3',
            'description' => 'Retrofit',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('projects', ['name' => 'Conveyor Line 3', 'company_id' => $companyId], 'ticketing');
    }

    public function test_customer_with_projects_cannot_be_deleted(): void
    {
        $this->post('/customers', ['name' => 'Acme']);
        $companyId = DB::connection('ticketing')->table('companies')->value('id');
        $this->post('/projects', ['company_id' => $companyId, 'name' => 'Line A']);

        $this->delete("/customers/{$companyId}")->assertSessionHasErrors('customer');
        $this->assertDatabaseHas('companies', ['id' => $companyId], 'ticketing');
    }

    public function test_project_with_tickets_cannot_be_deleted(): void
    {
        $this->post('/customers', ['name' => 'Acme']);
        $companyId = DB::connection('ticketing')->table('companies')->value('id');
        $this->post('/projects', ['company_id' => $companyId, 'name' => 'Line A']);
        $projectId = DB::connection('ticketing')->table('projects')->value('id');

        DB::connection('ticketing')->table('tickets')->insert([
            'ticket_no' => 'TKT-2026-0001',
            'project_id' => $projectId,
            'company_id' => $companyId,
            'title' => 'PLC fault',
        ]);

        $this->delete("/projects/{$projectId}")->assertSessionHasErrors('project');
        $this->assertDatabaseHas('projects', ['id' => $projectId], 'ticketing');
    }

    public function test_project_without_tickets_can_be_deleted(): void
    {
        $this->post('/customers', ['name' => 'Acme']);
        $companyId = DB::connection('ticketing')->table('companies')->value('id');
        $this->post('/projects', ['company_id' => $companyId, 'name' => 'Line A']);
        $projectId = DB::connection('ticketing')->table('projects')->value('id');

        $this->delete("/projects/{$projectId}")->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('projects', ['id' => $projectId], 'ticketing');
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
        });
        Schema::connection('ticketing')->create('project_fields', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('project_id');
        });
        Schema::connection('ticketing')->create('project_digest_emails', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('project_id');
        });
        Schema::connection('ticketing')->create('project_users', function (Blueprint $t) {
            $t->unsignedInteger('project_id');
            $t->unsignedInteger('user_id');
        });
    }
}
