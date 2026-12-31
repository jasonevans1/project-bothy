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
    @php
        $link = 'flex h-10 items-center whitespace-nowrap hover:text-zinc-800 aria-[current=page]:font-medium aria-[current=page]:text-zinc-800 aria-[current=page]:underline aria-[current=page]:decoration-2 aria-[current=page]:underline-offset-[5px] dark:hover:text-white dark:aria-[current=page]:text-white';
        $section = 'flex h-11 items-center whitespace-nowrap border-b-2 border-transparent pt-0.5 hover:text-zinc-800 aria-[current=page]:border-zinc-800 aria-[current=page]:font-medium aria-[current=page]:text-zinc-800 dark:hover:text-white dark:aria-[current=page]:border-white dark:aria-[current=page]:text-white';
        $current = fn (string $pattern) => request()->routeIs($pattern) ? ' aria-current="page"' : '';
    @endphp
    <header class="border-b border-zinc-200 px-4 text-sm text-zinc-500 dark:border-zinc-700 dark:text-zinc-400">
        <div class="mx-auto flex h-10 max-w-280 items-center gap-4">
            @if ($trip instanceof \App\Models\Trip)
                {{-- The trip home has the name on its cover. --}}
                <span class="min-w-0 flex-1 truncate">{{ request()->routeIs('trips.show') ? '' : $trip->name }}</span>
                @if (auth()->user()->trips()->count() > 1)
                    <a class="{{ $link }}" href="{{ route('home') }}">{{ __('All trips') }}</a>
                @endif
                @if ($isOrganizer)
                    <a class="{{ $link }}" href="{{ route('trips.settings', $trip) }}"{!! $current('trips.settings') !!}>{{ __('Settings') }}</a>
                @endif
                <a class="{{ $link }}" href="{{ route('trips.profile', $trip) }}"{!! $current('trips.profile') !!}>{{ __('Profile') }}</a>
            @else
                <a class="{{ $link }} min-w-0 flex-1" href="{{ route('home') }}"{!! $current('home') !!}>{{ __('Home') }}</a>
            @endif
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="{{ $link }} cursor-pointer">{{ __('Log out') }}</button>
            </form>
        </div>
        @if ($trip instanceof \App\Models\Trip)
            <nav aria-label="{{ __('Trip') }}" class="mx-auto flex max-w-280 justify-between sm:justify-start sm:gap-6">
                <a class="{{ $section }}" href="{{ route('trips.show', $trip) }}"{!! $current('trips.show') !!}>{{ __('Trip home') }}</a>
                <a class="{{ $section }}" href="{{ route('trips.ideas', $trip) }}"{!! $current('trips.ideas*') !!}>{{ __('Ideas') }}</a>
                <a class="{{ $section }}" href="{{ route('trips.matrix', $trip) }}"{!! $current('trips.matrix') !!}>{{ __('Matrix') }}</a>
                <a class="{{ $section }}" href="{{ route('trips.todos', $trip) }}"{!! $current('trips.todos*') !!}>{{ __('To-dos') }}</a>
                <a class="{{ $section }}" href="{{ route('trips.dates', $trip) }}"{!! $current('trips.dates*') !!}>{{ __('Dates') }}</a>
                @if ($isOrganizer)
                    <a class="{{ $section }}" href="{{ route('trips.members', $trip) }}"{!! $current('trips.members') !!}>{{ __('Members') }}</a>
                @endif
            </nav>
        @endif
    </header>
    <main class="p-4">
        {{ $slot }}
    </main>
    @fluxScripts
</body>
</html>
