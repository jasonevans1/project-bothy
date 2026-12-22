<x-layouts::guest>
    <p>{{ $message }}</p>
    <flux:button href="{{ $actionUrl }}" variant="primary" class="w-full">{{ $action }}</flux:button>
</x-layouts::guest>
