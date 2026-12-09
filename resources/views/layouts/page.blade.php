<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Bitmap Project Tracker' }}</title>

    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="{{ asset('js/tailwindcss.js') }}"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', '"Instrument Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                    },
                }
            }
        }
    </script>
</head>
<body class="bg-slate-50 text-slate-800 font-sans antialiased min-h-screen flex flex-col">

    <header class="bg-white border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-[1100px] mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between h-16 gap-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-blue-600 to-indigo-500 flex items-center justify-center text-white shadow-sm font-bold text-sm">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                </div>
                <h1 class="font-bold text-slate-900 text-base">{{ $title ?? 'Bitmap Project Tracker' }}</h1>
            </div>

            <nav class="flex items-center gap-1 bg-slate-100 p-1 rounded-xl text-sm font-medium">
                <a href="{{ route('project.index') }}" class="px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900">Tracker</a>
                <a href="{{ route('registry.customers') }}" class="px-3 py-1.5 rounded-lg {{ request()->routeIs('registry.customers*') ? 'bg-white text-blue-600 shadow-sm font-semibold' : 'text-slate-600 hover:text-slate-900' }}">Customers</a>
                <a href="{{ route('registry.projects') }}" class="px-3 py-1.5 rounded-lg {{ request()->routeIs('registry.projects*') ? 'bg-white text-blue-600 shadow-sm font-semibold' : 'text-slate-600 hover:text-slate-900' }}">Projects</a>
                <a href="{{ route('plans.create') }}" class="px-3 py-1.5 rounded-lg {{ request()->routeIs('plans.create') ? 'bg-white text-blue-600 shadow-sm font-semibold' : 'text-slate-600 hover:text-slate-900' }}">New Plan</a>
            </nav>

            <div class="flex items-center gap-2 text-xs font-semibold text-slate-600">
                {{ auth()->user()->name }}
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-2 py-1 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-600 hover:bg-slate-50">Sign out</button>
                </form>
            </div>
        </div>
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

</body>
</html>
