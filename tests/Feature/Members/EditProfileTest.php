<?php

use App\Enums\MemberColor;
use App\Livewire\EditProfile;
use App\Models\Member;
use App\Models\Trip;
use Livewire\Livewire;

beforeEach(function () {
    $this->trip = Trip::factory()->create();
    $this->member = Member::factory()->for($this->trip)->create(['color' => MemberColor::Red]);
    $this->user = $this->member->user;
});

test('AC13: a member can change their own name and pick a color from the palette of 8', function () {
    $this->actingAs($this->user)->get(route('trips.profile', $this->trip))
        ->assertOk()
        ->assertSeeInOrder(array_map(fn ($c) => ucfirst($c->value), MemberColor::cases()));

    Livewire::actingAs($this->user)->test(EditProfile::class, ['trip' => $this->trip])
        ->set('name', 'Fiona')
        ->set('color', 'teal')
        ->call('save')
        ->assertHasNoErrors();

    expect($this->user->fresh()->name)->toBe('Fiona')
        ->and($this->member->fresh()->color)->toBe(MemberColor::Teal);
});

it('rejects a color outside the palette and an empty name', function () {
    Livewire::actingAs($this->user)->test(EditProfile::class, ['trip' => $this->trip])
        ->set('name', '')
        ->set('color', 'puce')
        ->call('save')
        ->assertHasErrors(['name', 'color']);
});

it('allows a color someone else already uses', function () {
    Member::factory()->for($this->trip)->create(['color' => MemberColor::Blue]);

    Livewire::actingAs($this->user)->test(EditProfile::class, ['trip' => $this->trip])
        ->set('color', 'blue')
        ->call('save')
        ->assertHasNoErrors();

    expect($this->member->fresh()->color)->toBe(MemberColor::Blue);
});

it("changes only the logged-in member's record", function () {
    $other = Member::factory()->for($this->trip)->create(['color' => MemberColor::Pink]);
    $name = $other->user->name;

    Livewire::actingAs($this->user)->test(EditProfile::class, ['trip' => $this->trip])
        ->set('name', 'Fiona')
        ->set('color', 'green')
        ->call('save');

    expect($other->fresh()->color)->toBe(MemberColor::Pink)
        ->and($other->user->fresh()->name)->toBe($name);
});

it('returns 403 when saving after being removed from the trip', function () {
    $component = Livewire::actingAs($this->user)->test(EditProfile::class, ['trip' => $this->trip]);
    $this->member->delete();

    $component->call('save')->assertForbidden();
});

it('offers a light, dark and system appearance switch stored in the browser', function () {
    $this->actingAs($this->user)->get(route('trips.profile', $this->trip))
        ->assertOk()
        ->assertSee('x-model="$flux.appearance"', false)
        ->assertSeeInOrder(['Appearance', 'Light', 'Dark', 'System']);
});
