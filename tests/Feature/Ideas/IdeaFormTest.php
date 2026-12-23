<?php

use App\Enums\IdeaCategory;
use App\Enums\IdeaDuration;
use App\Enums\IdeaStatus;
use App\Livewire\IdeaForm;
use App\Models\Idea;
use App\Models\Member;
use App\Models\Trip;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->trip = Trip::factory()->create();
    $this->member = Member::factory()->for($this->trip)->create();
    $this->form = fn (array $params = []) => Livewire::actingAs($this->member->user)
        ->test(IdeaForm::class, ['trip' => $this->trip, ...$params]);
});

test('AC1: a member adds an idea with a title and category, saved as proposed and created by them', function () {
    $component = ($this->form)()
        ->set('title', 'Climb Ben Nevis')
        ->set('category', 'activity')
        ->call('save')
        ->assertHasNoErrors();

    $idea = $this->trip->ideas()->sole();

    expect($idea->title)->toBe('Climb Ben Nevis')
        ->and($idea->category)->toBe(IdeaCategory::Activity)
        ->and($idea->status)->toBe(IdeaStatus::Proposed)
        ->and($idea->created_by)->toBe($this->member->id);
    $component->assertRedirect(route('trips.ideas.show', [$this->trip, $idea]));
});

test('AC2: the category is required and must be one of the idea categories', function () {
    ($this->form)()
        ->set('title', 'Climb Ben Nevis')
        ->call('save')
        ->assertHasErrors(['category' => 'required'])
        ->set('category', 'spaceflight')
        ->call('save')
        ->assertHasErrors('category');

    expect(Idea::count())->toBe(0);
});

test('AC3: optional fields are saved, cost is stored in minor units and the photo must be jpg, png or webp up to 5 MB', function () {
    Storage::fake('public');
    $component = ($this->form)()->set('title', 'Talisker tour')->set('category', 'distillery');

    foreach ([UploadedFile::fake()->create('a.gif', 10, 'image/gif'), UploadedFile::fake()->create('a.jpg', 5121, 'image/jpeg')] as $photo) {
        $component->set('photo', $photo)->call('save')->assertHasErrors('photo');
    }

    $component->set('photo', null)
        ->set('url', 'ftp://example.test')->set('cost', '1.234')->set('currency', 'CHF')->set('duration', 'a week')
        ->call('save')
        ->assertHasErrors(['url', 'cost', 'currency', 'duration']);
    $component->set('cost', '100001')->call('save')->assertHasErrors(['cost' => 'max']);
    expect(Idea::count())->toBe(0);

    $component->set('url', 'https://example.test/talisker')
        ->set('description', 'Peaty')
        ->set('region', 'Skye')
        ->set('cost', '45.50')
        ->set('currency', 'EUR')
        ->set('duration', 'half day')
        ->set('bookingRequired', true)
        ->set('bookAheadNote', 'Book in May')
        ->set('photo', UploadedFile::fake()->create('a.webp', 5120, 'image/webp'))
        ->call('save')
        ->assertHasNoErrors();

    $idea = Idea::sole();

    expect($idea->only('url', 'description', 'region', 'est_cost_pp_minor', 'currency', 'booking_required', 'book_ahead_note'))->toBe([
        'url' => 'https://example.test/talisker',
        'description' => 'Peaty',
        'region' => 'Skye',
        'est_cost_pp_minor' => 4550,
        'currency' => 'EUR',
        'booking_required' => true,
        'book_ahead_note' => 'Book in May',
    ])->and($idea->duration)->toBe(IdeaDuration::HalfDay);
    Storage::disk('public')->assertExists($idea->image_path);
});

test('AC4: the creator or an organizer can edit an idea and other members get 403', function () {
    $idea = Idea::factory()->for($this->trip)->create([
        'created_by' => $this->member->id, 'title' => 'Old title', 'est_cost_pp_minor' => 4550, 'currency' => 'EUR', 'duration' => IdeaDuration::Evening,
    ]);
    $organizer = Member::factory()->organizer()->for($this->trip)->create();
    $other = Member::factory()->for($this->trip)->create();

    foreach ([[$this->member, 'By creator'], [$organizer, 'By organizer']] as [$editor, $title]) {
        Livewire::actingAs($editor->user)->test(IdeaForm::class, ['trip' => $this->trip, 'idea' => $idea->fresh()])
            ->assertSet('cost', '45.50')->assertSet('currency', 'EUR')->assertSet('duration', 'evening')
            ->set('title', $title)->call('save')->assertHasNoErrors()
            ->assertRedirect(route('trips.ideas.show', [$this->trip, $idea]));

        expect($idea->fresh())->title->toBe($title)->est_cost_pp_minor->toBe(4550)->created_by->toBe($this->member->id);
    }

    Livewire::actingAs($other->user)->test(IdeaForm::class, ['trip' => $this->trip, 'idea' => $idea])->assertForbidden();
    expect(Idea::count())->toBe(1);
});

it('suggests regions already used on the trip', function () {
    foreach (['Skye', 'Fife', 'Skye', null] as $region) {
        Idea::factory()->for($this->trip)->create(['region' => $region]);
    }
    Idea::factory()->create(['region' => 'Elsewhere']);

    ($this->form)()
        ->assertViewHas('regions', fn ($regions) => $regions->all() === ['Fife', 'Skye'])
        ->assertSeeHtml('<option value="Fife">')
        ->assertDontSee('Elsewhere');
});

it('removes or replaces the photo on edit', function () {
    Storage::fake('public');
    Storage::disk('public')->put('ideas/old.jpg', 'x');
    $idea = Idea::factory()->for($this->trip)->create(['created_by' => $this->member->id, 'image_path' => 'ideas/old.jpg']);

    ($this->form)(['idea' => $idea->fresh()])
        ->assertSee('Remove photo')
        ->assertSeeHtml($idea->photoUrl())
        ->set('photo', UploadedFile::fake()->create('new.png', 10, 'image/png'))
        ->call('save')->assertHasNoErrors();

    $replaced = $idea->fresh()->image_path;
    expect($replaced)->not->toBeNull()->not->toBe('ideas/old.jpg');
    Storage::disk('public')->assertExists($replaced)->assertMissing('ideas/old.jpg');

    ($this->form)(['idea' => $idea->fresh()])->set('removePhoto', true)->call('save')->assertHasNoErrors();

    expect($idea->fresh()->image_path)->toBeNull();
    Storage::disk('public')->assertMissing($replaced);
});

it('saves blank optional fields as null', function () {
    ($this->form)()->set('title', 'Stroll')->set('category', 'other')->call('save')->assertHasNoErrors();

    expect(Idea::sole()->only('url', 'description', 'region', 'est_cost_pp_minor', 'currency', 'duration', 'book_ahead_note', 'image_path'))
        ->each->toBeNull();
});

it('returns 403 for the form when the user is not on the trip', function () {
    $outsider = Member::factory()->organizer()->create()->user;

    Livewire::actingAs($outsider)->test(IdeaForm::class, ['trip' => $this->trip])->assertForbidden();
});
