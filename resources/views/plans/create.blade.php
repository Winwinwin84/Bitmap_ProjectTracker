@extends('layouts.page')

@section('content')
<div class="mb-6">
    <h2 class="text-lg font-bold text-slate-900">New Tracked Plan</h2>
    <p class="text-sm text-slate-500 mt-1">Pick a customer project from the shared registry to start a task plan (phases pre-filled, editable later in Setup).</p>
</div>

<div class="bg-white border border-slate-200 rounded-2xl overflow-x-auto">
    <table class="w-full min-w-[520px] text-sm">
        <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wide">
            <tr>
                <th class="text-left px-5 py-3 font-semibold">Project</th>
                <th class="text-left px-5 py-3 font-semibold">Customer</th>
                <th class="text-right px-5 py-3 font-semibold">Plan</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($sharedProjects as $sp)
            <tr>
                <td class="px-5 py-3 font-medium">{{ $sp->name }}</td>
                <td class="px-5 py-3 text-slate-600">{{ $sp->company }}</td>
                <td class="px-5 py-3 text-right">
                    @if($sp->tracked)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">Tracked ✓</span>
                    @endif
                    <form method="POST" action="{{ route('plans.store') }}" class="inline">
                        @csrf
                        <input type="hidden" name="ticketing_project_id" value="{{ $sp->id }}">
                        <button type="submit" class="px-3 py-1.5 rounded-lg {{ $sp->tracked ? 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' : 'bg-blue-600 hover:bg-blue-700 text-white' }} text-xs font-semibold transition">
                            {{ $sp->tracked ? 'Open plan' : '＋ Create plan' }}
                        </button>
                    </form>
                </td>
            </tr>
            @empty
            <tr><td colspan="3" class="px-5 py-8 text-center text-slate-400">No customer projects in the registry yet. Add them under Projects above.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
