<?php

use App\Livewire\IdeaComments;
use App\Models\Comment;
use App\Models\Idea;
use App\Models\Member;
use App\Models\Trip;
use Livewire\Livewire;

beforeEach(function () {
    $this->trip = Trip::factory()->create();
    $this->organizer = Member::factory()->organizer()->for($this->trip)->create();
    $this->author = Member::factory()->for($this->trip)->create();
    $this->other = Member::factory()->for($this->trip)->create();
    $this->idea = Idea::factory()->for($this->trip)->create(['created_by' => $this->other->id]);
    $this->thread = fn (Member $member) => Livewire::actingAs($member->user)
        ->test(IdeaComments::class, ['trip' => $this->trip, 'idea' => $this->idea]);
});

test('AC13: members comment, edit and delete their own comments, organizers delete any, and each shows the author and relative time', function () {
    $this->travelTo('2028-03-01 12:00:00');
    $this->author->user->update(['name' => 'Priya']);

    ($this->thread)($this->author)
        ->set('body', 'Looks steep')
        ->call('add')
        ->assertHasNoErrors()
        ->assertSet('body', '');
    $comment = $this->idea->comments()->sole();
    expect($comment->member_id)->toBe($this->author->id);

    $this->travel(2)->hours();

    ($this->thread)($this->other)
        ->assertSeeInOrder(['Priya', '2 hours ago', 'Looks steep'])
        // 12:00 UTC is 06:00 in the planning timezone.
        ->assertSeeHtml('datetime="2028-03-01T06:00:00-06:00"')
        ->assertDontSee('Edit')
        ->assertDontSee('Delete');

    ($this->thread)($this->author)
        ->assertSee('Edit')
        ->assertSee('Delete')
        ->set('body', 'half typed')
        ->call('edit', $comment->id)
        ->assertSet('editingBody', 'Looks steep')
        ->set('editingBody', 'Not too steep')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('editingId', null)
        ->assertSet('body', 'half typed')
        ->assertSee('Not too steep')
        ->call('delete', $comment->id)
        ->assertDontSee('Not too steep');
    expect(Comment::count())->toBe(0);

    $second = Comment::factory()->for($this->idea)->for($this->author)->create();
    ($this->thread)($this->organizer)
        ->assertSee('Delete')
        ->assertDontSee('Edit')
        ->call('delete', $second->id);
    expect(Comment::count())->toBe(0);
});

it("forbids a member from editing or deleting someone else's comment", function () {
    $comment = Comment::factory()->for($this->idea)->for($this->author)->create(['body' => 'Mine']);

    ($this->thread)($this->other)->call('edit', $comment->id)->assertForbidden();
    ($this->thread)($this->other)->set('editingId', $comment->id)->set('editingBody', 'Theirs')->call('save')->assertForbidden();
    ($this->thread)($this->other)->call('delete', $comment->id)->assertForbidden();
    ($this->thread)($this->organizer)->set('editingId', $comment->id)->set('editingBody', 'Theirs')->call('save')->assertForbidden();

    expect($comment->refresh()->body)->toBe('Mine');
});

it('rejects an empty or over-long comment', function () {
    $comment = Comment::factory()->for($this->idea)->for($this->author)->create(['body' => 'Original']);

    foreach (['', str_repeat('a', 2001)] as $bad) {
        ($this->thread)($this->author)
            ->set('body', $bad)
            ->call('add')
            ->assertHasErrors('body')
            ->call('edit', $comment->id)
            ->set('editingBody', $bad)
            ->call('save')
            ->assertHasErrors('editingBody');
    }

    expect($this->idea->comments()->pluck('body')->all())->toBe(['Original']);
});

it('404s on a comment id from another idea', function () {
    $foreign = Comment::factory()
        ->for(Idea::factory()->for($this->trip)->create())
        ->for($this->author)
        ->create(['body' => 'Elsewhere']);

    ($this->thread)($this->author)->call('edit', $foreign->id)->assertNotFound();
    ($this->thread)($this->author)->set('editingId', $foreign->id)->set('editingBody', 'Moved')->call('save')->assertNotFound();
    ($this->thread)($this->author)->call('delete', $foreign->id)->assertNotFound();

    expect($foreign->refresh()->body)->toBe('Elsewhere');
});

it('offers questions to start an empty thread only when the group is split', function () {
    ($this->thread)($this->author)->assertSee('No comments yet.')->assertDontSee('What would the others do?');

    $split = fn () => Livewire::actingAs($this->author->user)
        ->test(IdeaComments::class, ['trip' => $this->trip, 'idea' => $this->idea, 'split' => true]);
    $split()->assertSee('What would the others do?');

    Comment::factory()->for($this->idea)->for($this->author)->create();
    $split()->assertDontSee('No comments yet.')->assertDontSee('What would the others do?');
});

it('shows comments oldest first', function () {
    $comment = fn (string $body, string $at) => Comment::factory()->for($this->idea)->for($this->author)->create(['body' => $body, 'created_at' => $at]);
    $comment('Newest', '2028-03-03 12:00:00');
    $comment('Oldest', '2028-03-01 12:00:00');
    $comment('Tied first', '2028-03-02 12:00:00');
    $comment('Tied second', '2028-03-02 12:00:00');

    ($this->thread)($this->author)->assertSeeInOrder(['Oldest', 'Tied first', 'Tied second', 'Newest']);
});
