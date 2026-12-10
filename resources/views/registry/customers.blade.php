@extends('layouts.page')

@section('content')
<div class="flex items-start justify-between gap-4 mb-6">
    <div>
        <h2 class="text-lg font-bold text-slate-900">Customers</h2>
        <p class="text-sm text-slate-500 mt-1">Shared with the ticketing system — changes here appear there immediately, and vice versa.</p>
    </div>
</div>

<div class="bg-white border border-slate-200 rounded-2xl p-5 mb-6">
    <form method="POST" action="{{ route('registry.customers.store') }}" class="flex items-end gap-3">
        @csrf
        <div class="flex-1">
            <label for="name" class="block text-sm font-semibold text-slate-700 mb-1">New customer name</label>
            <input id="name" name="name" type="text" maxlength="255" required value="{{ old('name') }}"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                   placeholder="e.g. Acme Manufacturing">
        </div>
        <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition">＋ Add Customer</button>
    </form>
</div>

<div class="bg-white border border-slate-200 rounded-2xl overflow-x-auto">
    <table class="w-full min-w-[480px] text-sm">
        <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wide">
            <tr>
                <th class="text-left px-5 py-3 font-semibold">Customer</th>
                <th class="text-center px-5 py-3 font-semibold">Projects</th>
                <th class="text-right px-5 py-3 font-semibold">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($companies as $company)
            <tr>
                <td class="px-5 py-3">
                    <form method="POST" action="{{ route('registry.customers.update', $company->id) }}" class="flex items-center gap-2">
                        @csrf @method('PATCH')
                        <input name="name" type="text" maxlength="255" required value="{{ $company->name }}"
                               class="rounded-lg border border-transparent hover:border-slate-300 focus:border-blue-500 px-2 py-1 text-sm font-medium w-40 sm:w-64">
                        <button type="submit" class="text-xs text-blue-600 hover:underline">Rename</button>
                    </form>
                </td>
                <td class="px-5 py-3 text-center text-slate-600">{{ $company->projects_count }}</td>
                <td class="px-5 py-3 text-right">
                    <form method="POST" action="{{ route('registry.customers.destroy', $company->id) }}" onsubmit="return confirm('Delete customer {{ $company->name }}?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-xs text-rose-600 hover:underline">Delete</button>
                    </form>
                </td>
            </tr>
            @empty
            <tr><td colspan="3" class="px-5 py-8 text-center text-slate-400">No customers yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
