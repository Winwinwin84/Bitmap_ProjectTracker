@extends('layouts.page')

@section('title', 'Your Projects')

@section('content')
<div class="flex items-start justify-between gap-4 mb-6">
    <div>
        <h2 class="text-lg font-bold text-slate-900">Your Projects</h2>
        <p class="text-sm text-slate-500 mt-1">Pick a plan to open. Your last-used plan is remembered between visits.</p>
    </div>
    <a href="{{ route('plans.create') }}" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition shrink-0">＋ New Plan</a>
</div>

@if($plans->isEmpty())
    <div class="bg-white border border-slate-200 rounded-2xl p-10 text-center">
        <p class="text-slate-500 mb-4">No tracked plans yet.</p>
        <a href="{{ route('plans.create') }}" class="inline-block px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold">Create your first plan from a customer project</a>
    </div>
@else
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach($plans as $plan)
        <a href="{{ route('plans.switch', $plan->project->id) }}"
           class="group bg-white border border-slate-200 rounded-2xl p-5 hover:border-blue-300 hover:shadow-sm transition flex flex-col gap-3">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <h3 class="font-bold text-slate-900 group-hover:text-blue-600 transition">{{ $plan->project->name }}</h3>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $plan->project->customer ?: 'No customer' }}</p>
                </div>
                @if($plan->blockedTasks > 0)
                    <span class="shrink-0 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">{{ $plan->blockedTasks }} blocked</span>
                @endif
            </div>

            <div>
                <div class="flex items-center justify-between text-xs text-slate-500 mb-1.5">
                    <span>{{ $plan->completedTasks }} / {{ $plan->totalTasks }} tasks</span>
                    <span class="font-semibold text-slate-700">{{ $plan->progress }}%</span>
                </div>
                <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                    <div class="h-full rounded-full bg-gradient-to-r from-blue-500 to-indigo-500" style="width: {{ $plan->progress }}%"></div>
                </div>
            </div>

            <div class="flex items-center justify-between text-xs text-slate-400 mt-auto pt-1">
                <span>{{ $plan->project->start_date }} → {{ $plan->project->end_date }}</span>
                <span class="font-semibold text-blue-600 opacity-0 group-hover:opacity-100 transition">Open →</span>
            </div>
        </a>
        @endforeach
    </div>
@endif
@endsection
