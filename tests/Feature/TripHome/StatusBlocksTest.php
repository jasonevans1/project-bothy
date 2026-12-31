<?php

use App\Actions\RemoveMember;
use App\Enums\BlockStatus;
use App\Livewire\StatusBlocks;
use App\Models\Member;
use App\Models\StatusBlock;
use App\Models\Trip;
use Dom\HTMLDocument;
use Livewire\Livewire;

test('AC5: only organizers can add, edit, reorder or delete status blocks', function () {
    $trip = Trip::factory()->create();
    $user = Member::factory()->for($trip)->create()->user;
    $block = StatusBlock::factory()->for($trip)->create();

    $component = fn () => Livewire::actingAs($user)->test(StatusBlocks::class, ['trip' => $trip]);

    $component()->set('title', 'Flights')->set('status', 'done')->call('save')->assertForbidden();
    $component()->call('add')->assertForbidden();
    foreach (['edit', 'moveUp', 'moveDown', 'delete'] as $action) {
        $component()->call($action, $block->id)->assertForbidden();
    }
    $component()->call('sort', $block->id, 0)->assertForbidden();

    expect($trip->statusBlocks()->count())->toBe(1);
});

it('adds a block at the end for an organizer', function () {
    $trip = Trip::factory()->create();
    $user = Member::factory()->organizer()->for($trip)->create()->user;
    StatusBlock::factory()->for($trip)->create(['position' => 4]);

    $component = Livewire::actingAs($user)->test(StatusBlocks::class, ['trip' => $trip]);
    $component->set('title', 'Flights')->set('status', 'in_progress')->set('note', 'Waiting on Sam')->call('save')
        ->assertHasNoErrors()->assertSet('title', '');

    $block = $trip->statusBlocks()->where('title', 'Flights')->firstOrFail();
    expect($block->position)->toBe(5)
        ->and($block->status)->toBe(BlockStatus::InProgress)
        ->and($block->note)->toBe('Waiting on Sam');
});

it('edits a block\'s title, status and note', function () {
    $trip = Trip::factory()->create();
    $user = Member::factory()->organizer()->for($trip)->create()->user;
    $block = StatusBlock::factory()->for($trip)->create(['title' => 'Old']);

    Livewire::actingAs($user)->test(StatusBlocks::class, ['trip' => $trip])
        ->call('edit', $block->id)->assertSet('title', 'Old')
        ->set('title', 'New')->set('status', 'done')->set('note', 'All booked')->call('save');

    $block->refresh();
    expect($block->title)->toBe('New')
        ->and($block->status)->toBe(BlockStatus::Done)
        ->and($block->note)->toBe('All booked')
        ->and($trip->statusBlocks()->count())->toBe(1);
});

it('rejects an unknown status, a long title and a multi-line note', function () {
    $trip = Trip::factory()->create();
    $user = Member::factory()->organizer()->for($trip)->create()->user;

    Livewire::actingAs($user)->test(StatusBlocks::class, ['trip' => $trip])
        ->set('title', str_repeat('a', 61))->set('status', 'nope')->set('note', "a\nb")->call('save')
        ->assertHasErrors(['title', 'status', 'note']);

    expect($trip->statusBlocks()->count())->toBe(0);
});

it('moves a block up and down and ignores moves past either end', function () {
    $trip = Trip::factory()->create();
    $user = Member::factory()->organizer()->for($trip)->create()->user;
    [$a, $b, $c] = collect(['A', 'B', 'C'])->map(fn ($t, $i) => StatusBlock::factory()->for($trip)->create(['title' => $t, 'position' => $i]))->all();
    $order = fn () => $trip->statusBlocks()->orderBy('position')->orderBy('id')->pluck('title')->all();

    $component = Livewire::actingAs($user)->test(StatusBlocks::class, ['trip' => $trip]);
    $component->call('moveUp', $c->id);
    expect($order())->toBe(['A', 'C', 'B']);
    $component->call('moveDown', $c->id);
    expect($order())->toBe(['A', 'B', 'C']);
    $component->call('moveUp', $a->id)->call('moveDown', $c->id);
    expect($order())->toBe(['A', 'B', 'C']);
});

it('reorders blocks that share the same position', function () {
    $trip = Trip::factory()->create();
    $user = Member::factory()->organizer()->for($trip)->create()->user;
    [, , $c] = collect(['A', 'B', 'C'])->map(fn ($t) => StatusBlock::factory()->for($trip)->create(['title' => $t]))->all();

    Livewire::actingAs($user)->test(StatusBlocks::class, ['trip' => $trip])->call('moveUp', $c->id);

    expect($trip->statusBlocks()->orderBy('position')->orderBy('id')->pluck('title')->all())->toBe(['A', 'C', 'B']);
});

it('refuses an action from an organizer removed after the page was opened', function () {
    $trip = Trip::factory()->create();
    $member = Member::factory()->organizer()->for($trip)->create();
    $block = StatusBlock::factory()->for($trip)->create();

    $component = Livewire::actingAs($member->user)->test(StatusBlocks::class, ['trip' => $trip]);
    $member->delete();

    $component->call('delete', $block->id)->assertForbidden();
    expect($trip->statusBlocks()->count())->toBe(1);
});

it('returns 404 for a block from another trip', function () {
    $trip = Trip::factory()->create();
    $user = Member::factory()->organizer()->for($trip)->create()->user;
    $other = StatusBlock::factory()->create();

    $component = fn () => Livewire::actingAs($user)->test(StatusBlocks::class, ['trip' => $trip]);
    $component()->call('delete', $other->id)->assertNotFound();
    $component()->call('edit', $other->id)->assertNotFound();
    $component()->set('editingId', $other->id)->set('title', 'x')->set('status', 'done')->call('save')->assertNotFound();

    expect($other->fresh()->title)->not->toBe('x');
});

it('shows edit controls to organizers but not to members', function () {
    $trip = Trip::factory()->create();
    StatusBlock::factory()->for($trip)->create(['title' => 'Flights', 'status' => BlockStatus::UnderReview]);
    $organizer = Member::factory()->organizer()->for($trip)->create()->user;
    $member = Member::factory()->for($trip)->create()->user;

    Livewire::actingAs($organizer)->test(StatusBlocks::class, ['trip' => $trip])
        ->assertSee('Flights')->assertSee('Under review')->assertSee('Delete');
    Livewire::actingAs($member)->test(StatusBlocks::class, ['trip' => $trip])
        ->assertSee('Flights')->assertSee('Under review')->assertDontSee('Delete')->assertDontSee('Edit');
});

it('opens the add and edit form in a modal and closes it after saving', function () {
    $trip = Trip::factory()->create();
    $user = Member::factory()->organizer()->for($trip)->create()->user;
    $block = StatusBlock::factory()->for($trip)->create(['title' => 'Hotel']);

    Livewire::actingAs($user)->test(StatusBlocks::class, ['trip' => $trip])
        ->assertSee('Planning status')->assertSet('showForm', false)
        ->call('edit', $block->id)->assertSet('showForm', true)->assertSet('title', 'Hotel')
        // Closing with Escape only clears showForm; Add must not reopen the old block.
        ->set('showForm', false)
        ->call('add')->assertSet('showForm', true)->assertSet('editingId', null)->assertSet('title', '')
        ->set('title', 'Flights')->call('save')->assertSet('showForm', false);

    expect($trip->statusBlocks()->orderBy('id')->pluck('title')->all())->toBe(['Hotel', 'Flights']);
});

it('hides done items by default and shows them when show done is on', function () {
    $trip = Trip::factory()->create();
    $user = Member::factory()->organizer()->for($trip)->create()->user;
    StatusBlock::factory()->for($trip)->create(['title' => 'Flights']);
    StatusBlock::factory()->for($trip)->create(['title' => 'Rental car', 'status' => BlockStatus::Done]);

    Livewire::actingAs($user)->test(StatusBlocks::class, ['trip' => $trip])
        ->assertSee('Flights')->assertDontSee('Rental car')
        ->set('showDone', true)->assertSee('Rental car');
});

it('lets a member show done items', function () {
    $trip = Trip::factory()->create();
    $user = Member::factory()->for($trip)->create()->user;
    StatusBlock::factory()->for($trip)->create(['title' => 'Rental car', 'status' => BlockStatus::Done]);

    Livewire::actingAs($user)->test(StatusBlocks::class, ['trip' => $trip])
        ->set('showDone', true)->assertOk()->assertSee('Rental car');
});

it('offers the show done switch with a count only when there are done items', function () {
    $trip = Trip::factory()->create();
    $user = Member::factory()->for($trip)->create()->user;
    StatusBlock::factory()->for($trip)->create();
    $component = fn () => Livewire::actingAs($user)->test(StatusBlocks::class, ['trip' => $trip]);

    $component()->assertDontSee('Show done');

    StatusBlock::factory()->count(2)->for($trip)->create(['status' => BlockStatus::Done]);
    $component()->assertSee('Show done (2)')->set('showDone', true)->assertSee('Show done (2)');
});

it('keeps the switch available when every item is done', function () {
    $trip = Trip::factory()->create();
    $user = Member::factory()->for($trip)->create()->user;
    StatusBlock::factory()->for($trip)->create(['status' => BlockStatus::Done]);

    Livewire::actingAs($user)->test(StatusBlocks::class, ['trip' => $trip])
        ->assertSee('Planning status')->assertSee('Show done (1)')->assertSee('Everything here is done.')
        ->set('showDone', true)->assertDontSee('Everything here is done.');
});

it('offers dragging and moves on each item to organizers but not to members', function () {
    $trip = Trip::factory()->create();
    StatusBlock::factory()->for($trip)->create(['title' => 'Flights']);
    StatusBlock::factory()->for($trip)->create(['title' => 'Hotel']);
    $organizer = Member::factory()->organizer()->for($trip)->create()->user;
    $member = Member::factory()->for($trip)->create()->user;

    $component = Livewire::actingAs($organizer)->test(StatusBlocks::class, ['trip' => $trip]);
    foreach (['Flights', 'Hotel'] as $title) {
        $component->assertSeeHtml("aria-label=\"Move {$title} up\"")->assertSeeHtml("aria-label=\"Move {$title} down\"");
    }
    $component->assertSeeHtml('wire:sort="sort"');

    Livewire::actingAs($member)->test(StatusBlocks::class, ['trip' => $trip])->assertDontSeeHtml('aria-label="Move ')->assertDontSeeHtml('wire:sort');
});

it('disables moving the first visible item up and the last visible item down', function () {
    $trip = Trip::factory()->create();
    $user = Member::factory()->organizer()->for($trip)->create()->user;
    foreach (['Car' => BlockStatus::Done, 'Flights' => BlockStatus::NotStarted, 'Hotel' => BlockStatus::InProgress, 'Golf' => BlockStatus::UnderReview, 'Visa' => BlockStatus::Done] as $title => $status) {
        StatusBlock::factory()->for($trip)->create(['title' => $title, 'status' => $status]);
    }

    $component = Livewire::actingAs($user)->test(StatusBlocks::class, ['trip' => $trip]);
    $disabled = function () use ($component): array {
        $page = HTMLDocument::createFromString($component->html(), LIBXML_NOERROR);

        return array_map(fn ($button) => $button->getAttribute('aria-label'), iterator_to_array($page->querySelectorAll('button[aria-label^="Move "][disabled]')));
    };

    expect($disabled())->toBe(['Move Flights up', 'Move Golf down']);
    $component->set('showDone', true);
    expect($disabled())->toBe(['Move Car up', 'Move Visa down']);
});

it('moves an item past hidden done items to swap with the next visible one', function () {
    $trip = Trip::factory()->create();
    $user = Member::factory()->organizer()->for($trip)->create()->user;
    [, $b, $c] = collect(['A' => BlockStatus::NotStarted, 'B' => BlockStatus::Done, 'C' => BlockStatus::NotStarted])
        ->map(fn ($status, $title) => StatusBlock::factory()->for($trip)->create(['title' => $title, 'status' => $status]))->values()->all();
    $order = fn () => $trip->statusBlocks()->orderBy('position')->orderBy('id')->pluck('title')->all();

    $component = Livewire::actingAs($user)->test(StatusBlocks::class, ['trip' => $trip]);
    $component->call('moveUp', $c->id);
    expect($order())->toBe(['C', 'B', 'A']);
    $component->call('moveDown', $c->id);
    expect($order())->toBe(['A', 'B', 'C']);

    // A stale page can still ask to move an item that is now hidden.
    $component->call('moveUp', $b->id)->call('moveDown', $b->id);
    expect($order())->toBe(['A', 'B', 'C']);
});

it('swaps with an adjacent done item when show done is on', function () {
    $trip = Trip::factory()->create();
    $user = Member::factory()->organizer()->for($trip)->create()->user;
    [, , $c] = collect(['A' => BlockStatus::NotStarted, 'B' => BlockStatus::Done, 'C' => BlockStatus::NotStarted])
        ->map(fn ($status, $title) => StatusBlock::factory()->for($trip)->create(['title' => $title, 'status' => $status]))->values()->all();

    Livewire::actingAs($user)->test(StatusBlocks::class, ['trip' => $trip])
        ->set('showDone', true)->call('moveUp', $c->id);

    expect($trip->statusBlocks()->orderBy('position')->orderBy('id')->pluck('title')->all())->toBe(['A', 'C', 'B']);
});

it('wires each move button to its own item and direction, and the switch to show done', function () {
    $trip = Trip::factory()->create();
    $user = Member::factory()->organizer()->for($trip)->create()->user;
    $blocks = StatusBlock::factory()->count(2)->for($trip)->create();
    StatusBlock::factory()->for($trip)->create(['status' => BlockStatus::Done]);

    $html = Livewire::actingAs($user)->test(StatusBlocks::class, ['trip' => $trip])->html();
    $page = HTMLDocument::createFromString($html, LIBXML_NOERROR);

    foreach ($blocks as $block) {
        foreach (['up' => 'moveUp', 'down' => 'moveDown'] as $direction => $action) {
            expect($page->querySelector("button[aria-label=\"Move {$block->title} {$direction}\"]")?->getAttribute('wire:click'))
                ->toBe("{$action}({$block->id})");
        }
    }

    expect($page->querySelector('ui-switch')?->getAttribute('wire:model.live'))->toBe('showDone');
});

it('drops an item at a new place, leaving hidden done items where they are', function () {
    $trip = Trip::factory()->create();
    $user = Member::factory()->organizer()->for($trip)->create()->user;
    $a = StatusBlock::factory()->for($trip)->create(['title' => 'A']);
    foreach (['Done' => BlockStatus::Done, 'B' => BlockStatus::NotStarted, 'C' => BlockStatus::NotStarted] as $title => $status) {
        StatusBlock::factory()->for($trip)->create(['title' => $title, 'status' => $status]);
    }

    Livewire::actingAs($user)->test(StatusBlocks::class, ['trip' => $trip])->call('sort', $a->id, 2);

    expect($trip->statusBlocks()->orderBy('position')->pluck('title')->all())->toBe(['B', 'Done', 'C', 'A']);
});

it('sets an owner from the trip only, and clears them when they are removed', function () {
    $trip = Trip::factory()->create();
    $user = Member::factory()->organizer()->for($trip)->create()->user;
    $sarah = Member::factory()->for($trip)->create();
    $block = StatusBlock::factory()->for($trip)->create();
    $component = Livewire::actingAs($user)->test(StatusBlocks::class, ['trip' => $trip])->assertSee('Unassigned');

    $component->call('edit', $block->id)->set('ownerId', (string) Member::factory()->create()->id)->call('save')->assertHasErrors('ownerId');
    $component->set('ownerId', (string) $sarah->id)->call('save')->assertHasNoErrors();
    expect($block->fresh()->owner_member_id)->toBe($sarah->id);

    app(RemoveMember::class)->handle($sarah);
    expect($block->fresh()->owner_member_id)->toBeNull();
});

it('sums up progress across every item, hidden ones included', function () {
    $trip = Trip::factory()->create();
    $user = Member::factory()->for($trip)->create()->user;
    foreach ([BlockStatus::Done, BlockStatus::InProgress, BlockStatus::UnderReview, BlockStatus::NotStarted] as $status) {
        StatusBlock::factory()->for($trip)->create(['status' => $status]);
    }

    Livewire::actingAs($user)->test(StatusBlocks::class, ['trip' => $trip])
        ->assertSee('1 of 4 done')->assertSee('1 in progress, 1 under review, 1 not started');
});
