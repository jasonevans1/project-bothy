<x-layouts::app>
    <div class="mx-auto max-w-280">
        <flux:heading size="xl">Your trips</flux:heading>
        <ul class="mt-4 space-y-3">
            @foreach ($trips as $trip)
                <li>
                    <a class="block rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-800" href="{{ route('trips.show', $trip) }}">
                        <span class="block font-medium">{{ $trip->name }}</span>
                        <span class="block text-sm text-zinc-500">{{ $trip->dateLabel() }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</x-layouts::app>
