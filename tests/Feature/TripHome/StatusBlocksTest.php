<?php

use App\Enums\BlockStatus;
use App\Livewire\StatusBlocks;
use App\Models\Member;
use App\Models\StatusBlock;
use App\Models\Trip;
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
