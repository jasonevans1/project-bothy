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
                class="min-h-11 min-w-11 {{ $compact ? '' : 'px-2! whitespace-normal!' }}"
            >
                <span aria-hidden="true" @class(['me-1' => ! $compact])>{{ $case->emoji() }}</span>
                @unless ($compact)
                    <span>{{ $case->label() }}</span>
                @endunless
                @if ($score === $case->value)
                    <span aria-hidden="true" @class(['ms-0.5' => ! $compact])>✓</span>
                @endif
            </flux:button>
        @endforeach
    </div>

    @if ($passed)
        <p class="text-sm">{{ __('Voting is closed') }}</p>
    @endif

    @if ($withNote && $score !== null && ! $passed)
        <form wire:submit="saveNote" class="flex items-end gap-2 pt-3">
            <flux:input wire:model="note" :label="__('Note with your vote')" :placeholder="__('Why did you pick this?')" maxlength="140" field:class="flex-1" class:input="h-11" />
            <flux:button type="submit" class="min-h-11">{{ __('Save') }}</flux:button>
        </form>
    @endif
</div>
