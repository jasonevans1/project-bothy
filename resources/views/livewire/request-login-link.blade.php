<div>
    @if ($sent)
        <flux:heading size="lg">Check your email</flux:heading>
        <flux:text class="mt-2">If that address belongs to someone on a trip, we have sent a login link. It works once and expires in 15 minutes.</flux:text>
    @else
        <form wire:submit="send" class="space-y-4">
            <flux:heading size="lg">Log in</flux:heading>
            <flux:input wire:model="email" type="email" label="Email" autocomplete="email" required />
            <flux:button type="submit" variant="primary" class="w-full min-h-11">Email me a login link</flux:button>
        </form>
    @endif
</div>
