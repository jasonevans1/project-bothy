<div class="mx-auto max-w-md space-y-8">
    <flux:heading size="lg">{{ __('Members') }}</flux:heading>

    <form wire:submit="invite" class="space-y-4">
        <flux:input wire:model="name" :label="__('Name')" required />
        <flux:input wire:model="email" type="email" :label="__('Email')" required />
        <flux:button type="submit" variant="primary" class="min-h-11">{{ __('Send invite') }}</flux:button>
    </form>

    @if ($invites->isNotEmpty())
        <section class="space-y-2">
            <flux:heading>{{ __('Pending invites') }}</flux:heading>
            @foreach ($invites as $invite)
                <div wire:key="invite-{{ $invite->id }}" class="flex flex-wrap items-center gap-2">
                    <div class="grow">
                        <div>{{ $invite->name }}</div>
                        <div class="text-sm">{{ $invite->email }}@if ($invite->expires_at->isPast()) ({{ __('Expired') }})@endif</div>
                    </div>
                    <flux:button wire:click="resend({{ $invite->id }})" class="min-h-11">{{ __('Resend') }}</flux:button>
                    <flux:button wire:click="revoke({{ $invite->id }})" wire:confirm="{{ __('Revoke this invite?') }}" class="min-h-11">{{ __('Revoke') }}</flux:button>
                </div>
            @endforeach
        </section>
    @endif

    <section class="space-y-2">
        <flux:heading>{{ __('Members') }}</flux:heading>
        @foreach ($members as $member)
            <div wire:key="member-{{ $member->id }}" class="flex items-center gap-2">
                <span class="size-4 rounded-full {{ $member->color->dotClass() }}"></span>
                <span class="grow">{{ $member->user->name }} ({{ $member->role->value }})</span>
                @if ($member->id !== $currentId)
                    <flux:button wire:click="removeMember({{ $member->id }})" wire:confirm="{{ __('Remove :name from the trip?', ['name' => $member->user->name]) }}" class="min-h-11">{{ __('Remove') }}</flux:button>
                @endif
            </div>
        @endforeach
    </section>
</div>
