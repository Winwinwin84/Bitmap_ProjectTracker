@extends('layouts.page')

@section('content')
<div class="mb-6">
    <h2 class="text-lg font-bold text-slate-900">Customer Projects</h2>
    <p class="text-sm text-slate-500 mt-1">Shared with the ticketing system — tickets in the portal are filed against these projects.</p>
</div>

<div class="bg-white border border-slate-200 rounded-2xl p-5 mb-6">
    <form method="POST" action="{{ route('registry.projects.store') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
        @csrf
        <div>
            <label for="company_id" class="block text-sm font-semibold text-slate-700 mb-1">Customer</label>
            <select id="company_id" name="company_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach($companies as $company)
                    <option value="{{ $company->id }}" @selected(old('company_id') == $company->id)>{{ $company->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="name" class="block text-sm font-semibold text-slate-700 mb-1">Project name</label>
            <input id="name" name="name" type="text" maxlength="255" required value="{{ old('name') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label for="description" class="block text-sm font-semibold text-slate-700 mb-1">Description</label>
            <input id="description" name="description" type="text" maxlength="2000" value="{{ old('description') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition">＋ Create Project</button>
    </form>
    @if($companies->isEmpty())
        <p class="text-xs text-amber-700 mt-3">Add a customer first before creating projects.</p>
    @endif
</div>

<div class="bg-white border border-slate-200 rounded-2xl overflow-x-auto">
    <table class="w-full min-w-[640px] text-sm">
        <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wide">
            <tr>
                <th class="text-left px-5 py-3 font-semibold">Project</th>
                <th class="text-left px-5 py-3 font-semibold">Customer</th>
                <th class="text-left px-5 py-3 font-semibold">Description</th>
                <th class="text-right px-5 py-3 font-semibold">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($projects as $project)
            <tr>
                <form method="POST" action="{{ route('registry.projects.update', $project->id) }}">
                @csrf @method('PATCH')
                <td class="px-5 py-3"><input name="name" type="text" required maxlength="255" value="{{ $project->name }}" class="rounded-lg border border-transparent hover:border-slate-300 focus:border-blue-500 px-2 py-1 text-sm font-medium w-36 sm:w-48"></td>
                <td class="px-5 py-3 text-slate-600">{{ $project->company?->name ?? '—' }}</td>
                <td class="px-5 py-3"><input name="description" type="text" maxlength="2000" value="{{ $project->description }}" class="rounded-lg border border-transparent hover:border-slate-300 focus:border-blue-500 px-2 py-1 text-sm w-full max-w-xs"></td>
                <td class="px-5 py-3 text-right whitespace-nowrap">
                    <button type="submit" class="text-xs text-blue-600 hover:underline mr-3">Save</button>
                </form>
                    <form method="POST" action="{{ route('registry.projects.destroy', $project->id) }}" onsubmit="return confirm('Delete project {{ $project->name }}?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-xs text-rose-600 hover:underline">Delete</button>
                    </form>
                </td>
            </tr>
            @empty
            <tr><td colspan="4" class="px-5 py-8 text-center text-slate-400">No projects yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
