<x-layouts::app>
    <flux:heading size="xl">
        {{ request('filter') === 'not-voted' ? "Ideas you haven't voted on" : 'Ideas' }}
    </flux:heading>
    <p class="mt-4">The ideas board is coming.</p>
</x-layouts::app>
