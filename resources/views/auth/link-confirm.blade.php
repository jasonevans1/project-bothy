<x-layouts::guest>
    <flux:heading size="lg">{{ $heading }}</flux:heading>
    <p>{{ $body }}</p>
    <form method="POST" action="{{ url()->full() }}">
        @csrf
        <flux:button type="submit" variant="primary" class="w-full">Continue</flux:button>
    </form>
</x-layouts::guest>
