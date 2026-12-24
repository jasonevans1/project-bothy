@php
    $trip = request()->route('trip');
    $isOrganizer = $trip instanceof \App\Models\Trip && auth()->user()?->organizes($trip->id);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @fluxAppearance
</head>
<body class="min-h-screen bg-zinc-50 dark:bg-zinc-900">
    <header class="flex flex-wrap items-center gap-x-4 gap-y-1 border-b border-zinc-200 dark:border-zinc-700 px-4 py-2">
        @if ($trip instanceof \App\Models\Trip)
            <a class="py-3" href="{{ route('trips.show', $trip) }}">Trip home</a>
            <a class="py-3" href="{{ route('trips.ideas', $trip) }}">Ideas</a>
            <a class="py-3" href="{{ route('trips.matrix', $trip) }}">Matrix</a>
            <a class="py-3" href="{{ route('trips.todos', $trip) }}">To-dos</a>
            <a class="py-3" href="{{ route('trips.dates', $trip) }}">Dates</a>
            @if ($isOrganizer)
                <a class="py-3" href="{{ route('trips.members', $trip) }}">Members</a>
                <a class="py-3" href="{{ route('trips.settings', $trip) }}">Settings</a>
            @endif
            <a class="py-3" href="{{ route('trips.profile', $trip) }}">Profile</a>
            @if (auth()->user()->trips()->count() > 1)
                <a class="py-3" href="{{ route('home') }}">All trips</a>
            @endif
        @else
            <a class="py-3" href="{{ route('home') }}">Home</a>
        @endif
        <form method="POST" action="{{ route('logout') }}" class="ms-auto">
            @csrf
            <flux:button type="submit" size="sm">Log out</flux:button>
        </form>
    </header>
    <main class="p-4">
        {{ $slot }}
    </main>
    @fluxScripts
</body>
</html>
