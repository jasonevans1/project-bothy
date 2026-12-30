<?php

use App\Enums\IdeaCategory;
use App\Enums\IdeaDuration;
use App\Enums\IdeaStatus;
use App\Enums\MemberColor;
use App\Livewire\IdeaDetail;
use App\Models\Comment;
use App\Models\Idea;
use App\Models\IdeaVote;
use App\Models\Member;
use App\Models\Trip;
use App\Support\NeedsAttention;
use Livewire\Livewire;

beforeEach(function () {
    $this->trip = Trip::factory()->create();
    $this->organizer = Member::factory()->organizer()->for($this->trip)->create();
    $this->creator = Member::factory()->for($this->trip)->create();
    $this->other = Member::factory()->for($this->trip)->create();
    $this->idea = Idea::factory()->for($this->trip)->create(['created_by' => $this->creator->id, 'title' => 'Walk the Quiraing']);
    $this->detail = fn (Member $member, ?Idea $idea = null) => Livewire::actingAs($member->user)
        ->test(IdeaDetail::class, ['trip' => $this->trip, 'idea' => $idea ?? $this->idea]);
});

test('AC4: the creator or an organizer can delete an idea and other members get 403', function () {
    $second = Idea::factory()->for($this->trip)->create(['created_by' => $this->creator->id]);
    $edit = route('trips.ideas.edit', [$this->trip, $this->idea]);

    ($this->detail)($this->other)
        ->assertDontSee('Delete')
        ->assertDontSee($edit)
        ->call('delete')
        ->assertForbidden();
    $this->assertNotSoftDeleted($this->idea);

    ($this->detail)($this->creator)
        ->assertSee('Delete')
        ->assertSee($edit)
        ->call('delete')
        ->assertRedirect(route('trips.ideas', $this->trip));
    ($this->detail)($this->organizer, $second)->call('delete')->assertRedirect(route('trips.ideas', $this->trip));

    $this->assertSoftDeleted($this->idea);
    $this->assertSoftDeleted($second);
});

test('AC5: a deleted idea and its votes and comments are hidden from the detail page and the trip home count', function () {
    IdeaVote::factory()->for($this->idea)->for($this->creator)->create(['note' => 'Bring boots']);
    Comment::factory()->for($this->idea)->for($this->creator)->create(['body' => 'Looks steep']);
    $url = route('trips.ideas.show', [$this->trip, $this->idea]);
    $this->actingAs($this->other->user);
    expect((new NeedsAttention($this->other))->unvotedIdeas())->toBe(1);

    ($this->detail)($this->creator)->call('delete');

    $this->actingAs($this->other->user)->get($url)->assertNotFound();
    $this->get(route('trips.show', $this->trip))->assertOk()->assertDontSee($url)->assertDontSee('Bring boots')->assertDontSee('Looks steep');
    expect((new NeedsAttention($this->other))->unvotedIdeas())->toBe(0);
});

test("AC7: organizers change an idea's status and other members get 403", function () {
    ($this->detail)($this->creator)
        ->assertDontSee('Change status')
        ->set('status', 'planned')
        ->call('changeStatus')
        ->assertForbidden();
    expect($this->idea->refresh()->status)->toBe(IdeaStatus::Proposed);

    ($this->detail)($this->organizer)
        ->assertSee('Change status')
        ->assertSet('status', 'proposed')
        ->set('status', 'nonsense')
        ->call('changeStatus')
        ->assertHasErrors('status')
        ->set('status', 'planned')
        ->call('changeStatus')
        ->assertHasNoErrors();
    expect($this->idea->refresh()->status)->toBe(IdeaStatus::Planned)
        ->and($this->idea->decided_by)->toBe($this->organizer->id);
});

test('AC8: a status change appears in the trip home activity feed', function () {
    ($this->detail)($this->organizer)->set('status', 'planned')->call('changeStatus');

    $this->actingAs($this->other->user)->get(route('trips.show', $this->trip))
        ->assertSee("{$this->organizer->user->name} moved Walk the Quiraing to planned");
});

test("AC12: the detail page shows all fields and each current member's vote with name, color, score and note", function () {
    $this->travelTo('2028-03-01 12:00:00');
    config(['filesystems.photos' => 'public']);
    $this->creator->user->update(['name' => 'Priya']);
    $this->creator->update(['color' => MemberColor::Teal]);
    $this->organizer->user->update(['name' => 'Alex']);
    $this->idea->forceFill([
        'category' => IdeaCategory::DayTrip,
        'status' => IdeaStatus::Planned,
        'region' => 'Isle of Skye',
        'url' => 'https://example.test/quiraing',
        'description' => 'A ridge walk',
        'est_cost_pp_minor' => 4500,
        'currency' => 'GBP',
        'duration' => IdeaDuration::HalfDay,
        'booking_required' => true,
        'book_ahead_note' => 'Reserve parking',
        'image_path' => 'ideas/quiraing.jpg',
        'decided_by' => $this->organizer->id,
        // 02:00 UTC is still the previous evening in the planning timezone.
        'decided_at' => '2028-02-20 02:00:00',
    ])->save();
    IdeaVote::factory()->for($this->idea)->for($this->creator)->create(['score' => 3, 'note' => 'Bring boots']);

    ($this->detail)($this->other)
        ->assertSeeInOrder(['Walk the Quiraing', 'Day trip', 'Planned', 'Added by Priya', 'Decided by Alex', '19 Feb 2028', 'A ridge walk', 'example.test', 'Isle of Skye', 'Half day', 'Cost per person', '£45', 'Booking required', 'Yes', 'Reserve parking'])
        ->assertSeeHtml('href="https://example.test/quiraing"')
        ->assertSeeHtml('rel="noopener noreferrer"')
        ->assertSeeHtml('target="_blank"')
        ->assertSeeHtml('src="'.$this->idea->photoUrl().'"')
        ->assertSeeInOrder(['Group votes', 'Priya', 'Must do', '3', 'Bring boots'])
        ->assertSeeHtml('bg-teal-500');
});

it('offers to add a photo only to people who can edit the idea', function () {
    ($this->detail)($this->other)->assertDontSee('Add photo')->assertDontSee('More actions');
    ($this->detail)($this->creator)->assertSee('Add photo')->assertSee('More actions');

    $this->idea->forceFill(['image_path' => 'ideas/quiraing.jpg'])->save();
    ($this->detail)($this->creator)->assertDontSee('Add photo');
});

it('leaves out votes of removed members and shows the group score after a re-render', function () {
    $this->other->user->update(['name' => 'Gone Gary']);
    IdeaVote::factory()->for($this->idea)->for($this->creator)->create(['score' => 2]);
    IdeaVote::factory()->for($this->idea)->for($this->organizer)->create(['score' => 3]);
    IdeaVote::factory()->for($this->idea)->for($this->other)->create(['score' => 1]);
    $this->other->delete();

    ($this->detail)($this->creator)
        ->assertDontSee('Gone Gary')
        ->assertSeeVisible('Group score 5')
        ->call('$refresh')
        ->assertSeeVisible('Group score 5');
});
