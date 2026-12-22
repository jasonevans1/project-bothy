<x-layouts::app>
    <flux:heading size="xl">Your trips</flux:heading>
    <ul class="mt-4 space-y-2">
        @foreach ($trips as $trip)
            <li><a class="underline" href="{{ route('trips.show', $trip) }}">{{ $trip->name }}</a></li>
        @endforeach
    </ul>
</x-layouts::app>
