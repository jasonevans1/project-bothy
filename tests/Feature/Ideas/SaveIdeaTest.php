<?php

use App\Actions\DeleteIdea;
use App\Actions\SaveIdea;
use App\Enums\ActivityType;
use App\Enums\IdeaStatus;
use App\Models\Comment;
use App\Models\Idea;
use App\Models\IdeaVote;
use App\Models\Member;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->member = Member::factory()->create();
    $this->data = ['category' => 'sight', 'title' => 'Skye'];
});

it('creates a proposed idea created by the member on the trip', function () {
    $idea = app(SaveIdea::class)->handle($this->member->trip, $this->member, $this->data);

    expect($idea->exists)->toBeTrue()
        ->and($idea->title)->toBe('Skye')
        ->and($idea->status)->toBe(IdeaStatus::Proposed)
        ->and($idea->created_by)->toBe($this->member->id)
        ->and($idea->trip_id)->toBe($this->member->trip_id);
});

it('writes an idea added activity with the title, linked to the idea', function () {
    $idea = app(SaveIdea::class)->handle($this->member->trip, $this->member, $this->data);

    $activity = $this->member->trip->activities()->sole();

    expect($activity->type)->toBe(ActivityType::IdeaAdded)
        ->and($activity->member_id)->toBe($this->member->id)
        ->and($activity->meta)->toBe(['title' => 'Skye'])
        ->and($activity->subject?->is($idea))->toBeTrue();
});

it('stores the photo under a random name on the photos disk', function () {
    Storage::fake('photos-test');
    config()->set('filesystems.photos', 'photos-test');
    $photo = UploadedFile::fake()->create('p.jpg', 100, 'image/jpeg');

    $idea = app(SaveIdea::class)->handle($this->member->trip, $this->member, $this->data, $photo);

    expect($idea->fresh()->image_path)->toMatch('#^ideas/[A-Za-z0-9]{40}\.jpg$#');
    Storage::disk('photos-test')->assertExists($idea->image_path);
});

it('deletes the old photo when the photo is replaced or removed', function () {
    Storage::fake('public');
    $save = app(SaveIdea::class);
    $photo = fn () => UploadedFile::fake()->create('p.jpg', 100, 'image/jpeg');
    $idea = $save->handle($this->member->trip, $this->member, $this->data, $photo());
    $first = $idea->image_path;

    $save->handle($this->member->trip, $this->member, $this->data, $photo(), idea: $idea);
    $second = $idea->fresh()->image_path;

    expect($second)->not->toBe($first);
    Storage::disk('public')->assertMissing($first)->assertExists($second);

    $save->handle($this->member->trip, $this->member, $this->data, removePhoto: true, idea: $idea);

    expect($idea->fresh()->image_path)->toBeNull();
    Storage::disk('public')->assertMissing($second);
});

it('updates an idea without writing an activity', function () {
    $idea = Idea::factory()->for($this->member->trip)->create(['title' => 'Old', 'created_by' => $this->member->id]);

    app(SaveIdea::class)->handle($this->member->trip, $this->member, $this->data, idea: $idea);

    expect($idea->fresh()->title)->toBe('Skye')
        ->and($this->member->trip->activities()->count())->toBe(0);
});

it('soft deletes an idea, keeping its votes and comments in the database', function () {
    $idea = Idea::factory()->for($this->member->trip)->create(['created_by' => $this->member->id]);
    IdeaVote::factory()->for($idea)->create(['member_id' => $this->member->id]);
    Comment::factory()->for($idea)->create(['member_id' => $this->member->id]);

    app(DeleteIdea::class)->handle($idea);

    $this->assertSoftDeleted($idea);
    expect(IdeaVote::where('idea_id', $idea->id)->count())->toBe(1)
        ->and(Comment::where('idea_id', $idea->id)->count())->toBe(1);
});
