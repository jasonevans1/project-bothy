<section class="space-y-6">
    <div class="space-y-1">
        <flux:heading size="lg" level="2">{{ __('Comments') }}</flux:heading>
        @if ($comments->isEmpty())
            <flux:text>{{ $split ? __('No comments yet. The group is split, so start with a question:') : __('No comments yet.') }}</flux:text>
            @if ($split)
                <div class="flex flex-wrap gap-2 pt-3">
                    @foreach ([__('What would the others do?'), __('What would change your mind?')] as $question)
                        <flux:button wire:key="question-{{ $loop->index }}" x-on:click="$wire.body = {{ Js::from($question) }}; $refs.body.focus()" class="min-h-11">{{ $question }}</flux:button>
                    @endforeach
                </div>
            @endif
        @endif
    </div>

    @if ($comments->isNotEmpty())
        <ul class="space-y-3">
            @foreach ($comments as $comment)
                <li wire:key="comment-{{ $comment->id }}" class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="size-3 rounded-full {{ $comment->member?->color->dotClass() }}" aria-hidden="true"></span>
                        <span class="font-medium">{{ $comment->member?->user->name }}</span>
                        <time datetime="{{ $comment->created_at?->setTimezone($timezone)->toIso8601String() }}" class="text-sm">{{ $comment->created_at?->diffForHumans() }}</time>
                    </div>

                    @if ($editingId === $comment->id)
                        <form wire:submit="save" class="space-y-2">
                            <flux:textarea wire:model="editingBody" :label="__('Edit comment')" required maxlength="2000" />
                            <div class="flex flex-wrap gap-2">
                                <flux:button type="submit" variant="primary" class="min-h-11">{{ __('Save') }}</flux:button>
                                <flux:button wire:click="cancel" class="min-h-11">{{ __('Cancel') }}</flux:button>
                            </div>
                        </form>
                    @else
                        <p class="whitespace-pre-line break-words">{{ $comment->body }}</p>
                        <div class="flex flex-wrap gap-2">
                            @can('update', $comment)
                                <flux:button wire:click="edit({{ $comment->id }})" class="min-h-11">{{ __('Edit') }}</flux:button>
                            @endcan
                            @can('delete', $comment)
                                <flux:button wire:click="delete({{ $comment->id }})" wire:confirm="{{ __('Delete this comment?') }}" class="min-h-11">{{ __('Delete') }}</flux:button>
                            @endcan
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    <form wire:submit="add" class="space-y-3">
        <flux:textarea wire:model="body" x-ref="body" :label="__('Add a comment')" required maxlength="2000" />
        <flux:button type="submit" class="min-h-11">{{ __('Post comment') }}</flux:button>
    </form>
</section>
