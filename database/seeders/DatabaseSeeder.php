<?php

namespace Database\Seeders;

use App\Models\Group;
use App\Models\Phase;
use App\Models\Project;
use App\Models\User;
use App\Services\ProjectImportService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->ensureDefaultAdmin();

        $jsonPath = base_path('project_data.json');
        if (file_exists($jsonPath)) {
            $data = json_decode(file_get_contents($jsonPath), true);
            if ($data && ! empty($data['id'])) {
                app(ProjectImportService::class)->import($data);

                return;
            }
        }

        $this->seedDefaultTemplate();
    }

    /**
     * @deprecated Use {@see ProjectImportService::import()} instead.
     */
    public function seedFromData(array $data): void
    {
        app(ProjectImportService::class)->import($data);
    }

    public function seedDefaultTemplate(): void
    {
        $projectId = 'project-'.Str::uuid();
        $project = Project::create([
            'id' => $projectId,
            'name' => 'Automation Project Tracker',
            'customer' => 'Industrial Automation Client',
            'project_manager' => 'Project Lead',
            'start_date' => date('Y-m-d'),
            'end_date' => date('Y-m-d', strtotime('+4 months')),
            'settings' => ['autoSave' => true],
        ]);

        $groups = [
            ['id' => 'group-mechanical', 'name' => 'Mechanical'],
            ['id' => 'group-electrical', 'name' => 'Electrical'],
            ['id' => 'group-plc', 'name' => 'PLC Team'],
            ['id' => 'group-vision', 'name' => 'Vision / Software Team'],
            ['id' => 'group-project-management', 'name' => 'Project Management'],
            ['id' => 'group-quality', 'name' => 'Quality / Commissioning'],
        ];
        foreach ($groups as $g) {
            Group::create(array_merge($g, ['project_id' => $project->id]));
        }

        $phases = [
            ['id' => 'phase-1', 'order' => 1, 'name' => 'System Design & Procurement', 'description' => 'Electrical schematics, mechanical BOM, long-lead hardware.'],
            ['id' => 'phase-2', 'order' => 2, 'name' => 'Panel Wiring & Mechanical Assembly', 'description' => 'Control panel build, vision rig assembly, sensor mounting.'],
            ['id' => 'phase-3', 'order' => 3, 'name' => 'Software & PLC Development', 'description' => 'PLC ladder / structured text, HMI screens, PC vision software.'],
            ['id' => 'phase-4', 'order' => 4, 'name' => 'Internal Integration & FAT', 'description' => 'Dry run, cycle time verification, debugging, FAT.'],
            ['id' => 'phase-5', 'order' => 5, 'name' => 'Onsite Installation & Commissioning', 'description' => 'Delivery, mechanical/electrical hookup at client site.'],
            ['id' => 'phase-6', 'order' => 6, 'name' => 'SAT & Final Buyoff', 'description' => 'Production run validation, operator training, handover sign-off.'],
        ];
        foreach ($phases as $p) {
            Phase::create(array_merge($p, ['project_id' => $project->id]));
        }
    }

    /**
     * Ensure at least one admin account exists so the tracker is never locked out.
     * Override the bootstrap credentials via ADMIN_EMAIL / ADMIN_PASSWORD in .env.
     */
    protected function ensureDefaultAdmin(): void
    {
        if (User::count() > 0) {
            return;
        }

        User::create([
            'name' => 'Administrator',
            'username' => env('ADMIN_USERNAME', 'admin'),
            'email' => env('ADMIN_EMAIL', 'admin@bitmap.local'),
            'password' => env('ADMIN_PASSWORD', 'change-me-now'),
            'role' => 'admin',
            'active' => true,
        ]);
    }
}
