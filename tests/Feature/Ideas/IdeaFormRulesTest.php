<?php

use App\Livewire\IdeaForm;
use App\Models\Idea;
use App\Models\Member;
use App\Models\Trip;
use App\Support\SafeFetch;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->trip = Trip::factory()->create();
    $this->member = Member::factory()->for($this->trip)->create();
    $this->form = fn (array $params = []) => Livewire::actingAs($this->member->user)
        ->test(IdeaForm::class, ['trip' => $this->trip, ...$params]);
});

it('fills the edit form with the saved text fields', function () {
    $idea = Idea::factory()->for($this->trip)->create([
        'created_by' => $this->member->id,
        'url' => 'https://example.test/tour',
        'description' => 'Peaty',
        'region' => 'Skye',
        'book_ahead_note' => 'Book in May',
        'est_cost_pp_minor' => 123450,
        'currency' => 'GBP',
    ]);

    ($this->form)(['idea' => $idea->fresh()])
        ->assertSet('url', 'https://example.test/tour')
        ->assertSet('description', 'Peaty')
        ->assertSet('region', 'Skye')
        ->assertSet('bookAheadNote', 'Book in May')
        ->assertSet('cost', '1234.50');
});

it('leaves the edit form blank for fields the idea does not have', function () {
    $idea = Idea::factory()->for($this->trip)->create([
        'created_by' => $this->member->id,
        'url' => null,
        'description' => null,
        'region' => null,
        'book_ahead_note' => null,
        'est_cost_pp_minor' => null,
    ]);

    ($this->form)(['idea' => $idea->fresh()])
        ->assertSet('url', '')
        ->assertSet('description', '')
        ->assertSet('region', '')
        ->assertSet('bookAheadNote', '')
        ->assertSet('cost', '');
});

it('rejects a field that breaks its rule and saves nothing', function (string $field, string $value, string $rule) {
    ($this->form)()
        ->set('title', 'Skye')
        ->set('category', 'sight')
        ->set('cost', '10')
        ->set($field, $value)
        ->call('save')
        ->assertHasErrors([$field => $rule]);

    expect(Idea::count())->toBe(0);
})->with([
    'no title' => ['title', '', 'required'],
    'long title' => ['title', str_repeat('a', 121), 'max'],
    'no category' => ['category', '', 'required'],
    'long link' => ['url', 'https://example.com/'.str_repeat('a', 2048), 'max'],
    'long description' => ['description', str_repeat('a', 2001), 'max'],
    'long region' => ['region', str_repeat('a', 61), 'max'],
    'three decimal places' => ['cost', '1.234', 'decimal'],
    'negative cost' => ['cost', '-1', 'min'],
    'huge cost' => ['cost', '100001', 'max'],
    'cost without currency' => ['currency', '', 'required_with'],
    'unsupported currency' => ['currency', 'CHF', 'in'],
    'long book-ahead note' => ['bookAheadNote', str_repeat('a', 201), 'max'],
]);

it('rejects a photo of the wrong type or size', function (string $name, int $kilobytes, string $mime, string $rule) {
    Storage::fake('public');

    ($this->form)()
        ->set('title', 'Skye')
        ->set('category', 'sight')
        ->set('photo', UploadedFile::fake()->create($name, $kilobytes, $mime))
        ->call('save')
        ->assertHasErrors(['photo' => $rule]);

    expect(Idea::count())->toBe(0);
})->with([
    'gif' => ['a.gif', 10, 'image/gif', 'mimes'],
    'over 5 MB' => ['a.jpg', 5121, 'image/jpeg', 'max'],
]);

it('stores the cost in minor units without floating point drift', function (string $cost, int $minor) {
    ($this->form)()
        ->set('title', 'Skye')
        ->set('category', 'sight')
        ->set('cost', $cost)
        ->call('save')
        ->assertHasNoErrors();

    expect(Idea::sole()->est_cost_pp_minor)->toBe($minor);
})->with([
    'product just below the whole number' => ['0.29', 29],
    'product just above the whole number' => ['0.07', 7],
]);

it('forbids previewing and dropping a photo once the member has left the trip', function (string $action) {
    $form = ($this->form)();
    $this->member->delete();

    $action === 'preview'
        ? $form->set('url', 'not a link')->assertForbidden()
        : $form->call('dropPreviewPhoto')->assertForbidden();
})->with(['preview', 'drop photo']);

it('forbids saving once the member may no longer edit the idea, before reporting any field errors', function () {
    $idea = Idea::factory()->for($this->trip)->create(['created_by' => $this->member->id, 'title' => 'Old title']);
    $form = ($this->form)(['idea' => $idea->fresh()]);
    $idea->forceFill(['created_by' => Member::factory()->for($this->trip)->create()->id])->save();

    $form->set('title', '')->call('save')->assertForbidden();

    expect($idea->fresh()->title)->toBe('Old title');
});

it('does not spend the preview allowance on half-typed links', function () {
    $this->app->instance(SafeFetch::class, new SafeFetch(fn (string $host): array => ['93.184.216.34']));
    Http::fake(['*' => Http::response(
        '<meta property="og:title" content="Talisker Tour">',
        200,
        ['Content-Type' => 'text/html'],
    )]);
    $form = ($this->form)();

    // The limit is 20 previews a minute.
    foreach (range(1, 20) as $attempt) {
        $form->set('url', "half typed {$attempt}");
    }

    $form->set('url', 'https://example.com/tour')->assertSet('title', 'Talisker Tour');
});
