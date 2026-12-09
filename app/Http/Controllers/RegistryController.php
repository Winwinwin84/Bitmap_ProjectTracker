<?php

namespace App\Http\Controllers;

use App\Models\SharedCompany;
use App\Models\SharedProject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

/**
 * Customers (companies) and customer projects, stored in the ticketing
 * system's database so both apps share one registry. All logged-in staff
 * may edit, mirroring the ticketing admin behaviour.
 */
class RegistryController extends Controller
{
    public function customers(): View
    {
        $companies = SharedCompany::withCount('projects')->orderBy('name')->get();

        return view('registry.customers', compact('companies'));
    }

    public function storeCustomer(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('ticketing.companies', 'name')],
        ]);

        SharedCompany::create(['name' => trim($data['name'])]);

        return back()->with('success', 'Customer added.');
    }

    public function updateCustomer(Request $request, int $id): RedirectResponse
    {
        $company = SharedCompany::findOrFail($id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('ticketing.companies', 'name', $id, 'id')],
        ]);

        $company->update(['name' => trim($data['name'])]);

        return back()->with('success', 'Customer renamed.');
    }

    public function destroyCustomer(int $id): RedirectResponse
    {
        $company = SharedCompany::findOrFail($id);

        $ticketCount = DB::connection('ticketing')->table('tickets')->where('company_id', $id)->count();
        $projectCount = SharedProject::where('company_id', $id)->count();

        if ($ticketCount > 0 || $projectCount > 0) {
            return back()->withErrors(['customer' => "Cannot delete \"{$company->name}\": it still has {$projectCount} project(s) and {$ticketCount} ticket(s). Remove those first."]);
        }

        $company->delete();

        return back()->with('success', "Customer \"{$company->name}\" deleted.");
    }

    public function projects(): View
    {
        $projects = SharedProject::with('company')->orderBy('name')->get();
        $companies = SharedCompany::orderBy('name')->get();

        return view('registry.projects', compact('projects', 'companies'));
    }

    public function storeProject(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_id' => ['required', 'integer', 'exists:ticketing.companies,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            SharedProject::create([
                'company_id' => $data['company_id'],
                'name' => trim($data['name']),
                'description' => trim($data['description'] ?? ''),
            ]);
        } catch (Throwable $e) {
            return back()->withErrors(['project' => 'Could not create project (a project with that name may already exist for this customer).']);
        }

        return back()->with('success', 'Project created.');
    }

    public function updateProject(Request $request, int $id): RedirectResponse
    {
        $project = SharedProject::findOrFail($id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $project->update([
                'name' => trim($data['name']),
                'description' => trim($data['description'] ?? ''),
            ]);
        } catch (Throwable $e) {
            return back()->withErrors(['project' => 'Could not rename project (the name may already be used by this customer).']);
        }

        return back()->with('success', 'Project updated.');
    }

    public function destroyProject(int $id): RedirectResponse
    {
        $project = SharedProject::findOrFail($id);

        $ticketCount = DB::connection('ticketing')->table('tickets')->where('project_id', $id)->count();

        if ($ticketCount > 0) {
            return back()->withErrors(['project' => "Cannot delete \"{$project->name}\": it still has {$ticketCount} ticket(s)."]);
        }

        // Mirror ticketing's cleanup so the shared rows stay consistent.
        DB::connection('ticketing')->table('project_fields')->where('project_id', $id)->delete();
        DB::connection('ticketing')->table('project_digest_emails')->where('project_id', $id)->delete();
        DB::connection('ticketing')->table('project_users')->where('project_id', $id)->delete();
        $project->delete();

        return back()->with('success', "Project \"{$project->name}\" deleted.");
    }
}
