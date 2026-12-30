<div class="space-y-2">
    @php($passed = $idea->status === \App\Enums\IdeaStatus::Passed)

    <div class="grid gap-2 {{ $compact ? 'grid-cols-4' : 'grid-cols-2' }}">
        @foreach (\App\Enums\VoteScore::cases() as $case)
            <flux:button
                wire:key="score-{{ $case->value }}"
                wire:click="vote({{ $case->value }})"
                aria-pressed="{{ $score === $case->value ? 'true' : 'false' }}"
                :aria-label="$compact ? $case->label() : null"
                :variant="$score === $case->value ? 'primary' : 'outline'"
                :disabled="$passed"
                class="min-h-11 min-w-11"
            >
                <span aria-hidden="true">{{ $case->emoji() }}</span>
                @unless ($compact)
                    <span>{{ $case->label() }}</span>
                @endunless
                @if ($score === $case->value)
                    <span aria-hidden="true">✓</span>
                @endif
            </flux:button>
        @endforeach
    </div>

    @if ($passed)
        <p class="text-sm">{{ __('Voting is closed') }}</p>
    @endif

    @if ($withNote && $score !== null && ! $passed)
        <form wire:submit="saveNote" class="flex flex-wrap items-end gap-2">
            <flux:input wire:model="note" :label="__('Note')" maxlength="140" class="min-h-11" />
            <flux:button type="submit" class="min-h-11">{{ __('Save') }}</flux:button>
        </form>
    @endif
</div>
