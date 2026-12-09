<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Bitmap Project Tracker' }}</title>

    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100/70 text-slate-800 font-sans antialiased min-h-screen">

<div class="flex min-h-screen">

    <!-- ============ Sidebar ============ -->
    <aside class="hidden md:flex w-60 shrink-0 flex-col bg-slate-900 text-slate-300 sticky top-0 h-screen">
        <a href="{{ route('plans.index') }}" class="flex items-center gap-2.5 px-5 h-16 border-b border-white/10 hover:bg-white/5 transition">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-tr from-blue-500 to-indigo-400 flex items-center justify-center text-white shadow">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
            </div>
            <div class="leading-tight">
                <div class="text-white font-bold text-sm tracking-tight">Bitmap Tracker</div>
                <div class="text-[10px] text-slate-400 uppercase tracking-widest">Project Delivery</div>
            </div>
        </a>

        <div class="flex-1 overflow-y-auto py-4">
            @php
                $sideItem = fn($active) => 'flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-[13px] transition ' .
                    ($active ? 'bg-blue-600/90 text-white font-semibold shadow-sm' : 'text-slate-400 hover:bg-white/5 hover:text-slate-200');
            @endphp
            <nav class="space-y-0.5 px-3">
                <a href="{{ route('plans.index') }}" class="{{ $sideItem(request()->routeIs('plans.index')) }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"></path></svg>
                    Your Projects
                </a>
                <a href="{{ route('project.index') }}" class="{{ $sideItem(false) }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                    Open Tracker
                </a>
                <a href="{{ route('plans.create') }}" class="{{ $sideItem(request()->routeIs('plans.create')) }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    New Plan
                </a>

                <div class="pt-5 pb-2 px-2.5 text-[10px] font-bold uppercase tracking-widest text-slate-500">Shared Registry</div>
                <a href="{{ route('registry.customers') }}" class="{{ $sideItem(request()->routeIs('registry.customers*')) }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    Customers
                </a>
                <a href="{{ route('registry.projects') }}" class="{{ $sideItem(request()->routeIs('registry.projects*')) }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                    Projects
                </a>
            </nav>
        </div>

        <div class="border-t border-white/10 p-4">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-full bg-blue-500/20 text-blue-300 flex items-center justify-center text-xs font-bold shrink-0" title="{{ auth()->user()->email }}">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>
                <div class="flex-1 min-w-0 leading-tight">
                    <div class="text-[13px] font-semibold text-white truncate">{{ auth()->user()->name }}</div>
                    <div class="text-[10px] text-slate-500 uppercase tracking-wide">{{ auth()->user()->role }}</div>
                </div>
                <form method="POST" action="{{ route('logout') }}" title="Sign out">
                    @csrf
                    <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-white/10 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- ============ Main column ============ -->
    <div class="flex-1 min-w-0 flex flex-col">
        <header class="md:hidden bg-slate-900 text-white px-4 h-14 flex items-center justify-between">
            <a href="{{ route('plans.index') }}" class="font-bold text-sm">Bitmap Tracker</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-xs text-slate-300">Sign out</button>
            </form>
        </header>

        <main class="max-w-[1100px] w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 flex-1">
            @if(session('success'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm px-4 py-2.5 rounded-xl mb-4">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="bg-rose-50 border border-rose-200 text-rose-800 text-sm px-4 py-2.5 rounded-xl mb-4">{{ $errors->first() }}</div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

</body>
</html>
