<?php

use App\Livewire\ManageMembers;
use App\Models\Invite;
use App\Models\Member;
use App\Models\Trip;
use App\Notifications\TripInvite;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    Notification::fake();
    $this->trip = Trip::factory()->create();
    $this->organizer = Member::factory()->organizer()->for($this->trip)->create();
    $this->page = fn ($user = null) => Livewire::actingAs($user ?? $this->organizer->user)
        ->test(ManageMembers::class, ['trip' => $this->trip]);
});

test('AC1: an organizer invites someone and an invite email with a 7-day link is sent', function () {
    ($this->page)()
        ->set('name', 'Fiona')
        ->set('email', 'Fiona@Example.com')
        ->call('invite')
        ->assertHasNoErrors()
        ->assertSet('name', '')
        ->assertSet('email', '');

    $invite = $this->trip->invites()->sole();
    expect($invite->email)->toBe('fiona@example.com')
        ->and($invite->expires_at->isSameDay(now()->addDays(7)))->toBeTrue();
    Notification::assertSentOnDemand(TripInvite::class);
});

test('AC4: a member who tries to invite gets a 403 and no invite is created', function () {
    $member = Member::factory()->for($this->trip)->create();

    $this->actingAs($member->user)->get(route('trips.members', $this->trip))->assertForbidden();

    ($this->page)($member->user)->assertForbidden();

    expect(Invite::count())->toBe(0);
});

test('AC6: inviting an existing member shows a validation error', function () {
    $member = Member::factory()->for($this->trip)->create();

    ($this->page)()
        ->set('name', 'Dup')
        ->set('email', $member->user->email)
        ->call('invite')
        ->assertHasErrors(['email']);

    expect(Invite::count())->toBe(0);
    Notification::assertNothingSent();
});

test('AC14: a removed member gets a 403 on every request straight away', function () {
    $second = Member::factory()->organizer()->for($this->trip)->create();
    $open = ($this->page)($second->user);

    ($this->page)()->call('removeMember', $second->id);

    $this->actingAs($second->user)->get(route('trips.show', $this->trip))->assertForbidden();
    $open->set('name', 'X')->set('email', 'x@example.com')->call('invite')->assertForbidden();
    expect(Invite::count())->toBe(0);
});

it('lets an organizer resend and revoke a pending invite and remove a member', function () {
    $member = Member::factory()->for($this->trip)->create();
    $invite = Invite::factory()->for($this->trip)->create(['expires_at' => now()->subDay()]);

    ($this->page)()
        ->assertSee($invite->email)
        ->call('resend', $invite->id)
        ->call('revoke', $invite->id)
        ->call('removeMember', $member->id);

    Notification::assertSentOnDemand(TripInvite::class);
    expect(Invite::count())->toBe(0)
        ->and($member->fresh()->trashed())->toBeTrue();
});

it('returns 403 for every action once an organizer has been removed', function () {
    $second = Member::factory()->organizer()->for($this->trip)->create();
    $invite = Invite::factory()->for($this->trip)->create();
    $open = fn () => ($this->page)($second->user);
    $components = [$open(), $open(), $open()];
    $second->delete();

    $components[0]->call('resend', $invite->id)->assertForbidden();
    $components[1]->call('revoke', $invite->id)->assertForbidden();
    $components[2]->call('removeMember', $this->organizer->id)->assertForbidden();

    expect(Invite::count())->toBe(1)->and($this->organizer->fresh()->trashed())->toBeFalse();
});

it('cannot resend, revoke or remove records from another trip', function () {
    $other = Trip::factory()->create();
    $invite = Invite::factory()->for($other)->create();
    $member = Member::factory()->for($other)->create();

    ($this->page)()
        ->call('resend', $invite->id)->assertNotFound();
    ($this->page)()
        ->call('revoke', $invite->id)->assertNotFound();
    ($this->page)()
        ->call('removeMember', $member->id)->assertNotFound();

    expect(Invite::count())->toBe(1)->and($member->fresh()->trashed())->toBeFalse();
    Notification::assertNothingSent();
});

it('does not offer or allow removing yourself', function () {
    ($this->page)()
        ->assertDontSeeHtml('removeMember('.$this->organizer->id.')')
        ->call('removeMember', $this->organizer->id)
        ->assertForbidden();

    expect($this->organizer->fresh()->trashed())->toBeFalse();
});
