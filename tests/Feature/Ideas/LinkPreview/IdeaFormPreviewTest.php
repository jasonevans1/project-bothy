<?php

use App\Livewire\IdeaForm;
use App\Models\Idea;
use App\Models\Member;
use App\Support\SafeFetch;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('public');
    $this->app->instance(SafeFetch::class, new SafeFetch(fn (string $host): array => ['93.184.216.34']));
    $this->png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    Http::fake(fn (Request $request) => match ($request->url()) {
        'https://example.com/tour' => Http::response(
            '<meta property="og:title" content="Talisker Tour"><meta property="og:description" content="Peaty."><meta property="og:image" content="/tour.png">',
            200,
            ['Content-Type' => 'text/html'],
        ),
        'https://example.com/tour.png' => Http::response($this->png, 200, ['Content-Type' => 'image/png']),
        default => Http::response('', 404),
    });
    $this->member = Member::factory()->create();
    $this->form = fn (array $params = []) => Livewire::actingAs($this->member->user)
        ->test(IdeaForm::class, ['trip' => $this->member->trip, ...$params]);
});

test('AC6: pasting a link fills in the empty title, description and photo from the page, and the photo is copied to our storage on save', function () {
    ($this->form)()
        ->set('url', 'https://example.com/tour')
        ->assertSet('title', 'Talisker Tour')
        ->assertSet('description', 'Peaty.')
        ->assertSet('photoUrl', 'https://example.com/tour.png')
        ->assertSeeHtml('src="https://example.com/tour.png"')
        ->set('category', 'distillery')
        ->call('save')
        ->assertHasNoErrors();

    $idea = $this->member->trip->ideas()->sole();

    expect($idea->title)->toBe('Talisker Tour')
        ->and($idea->description)->toBe('Peaty.')
        ->and(Storage::disk('public')->get($idea->image_path))->toBe($this->png);
});

it('keeps what the member already typed in the title and description', function () {
    ($this->form)()
        ->set('title', 'My title')
        ->set('description', 'My words')
        ->set('url', 'https://example.com/tour')
        ->assertSet('title', 'My title')
        ->assertSet('description', 'My words')
        ->assertSet('photoUrl', 'https://example.com/tour.png');
});

it('shows no error and changes nothing when the preview fails or the address is refused', function (string $url) {
    ($this->form)()
        ->set('url', $url)
        ->assertHasNoErrors()
        ->assertSet('url', $url)
        ->assertSet('title', '')
        ->assertSet('description', '')
        ->assertSet('photoUrl', '');
})->with([
    'missing page' => 'https://example.com/missing',
    'internal address' => 'http://169.254.169.254/latest',
    'not a link' => 'talisker',
    'not http' => 'ftp://example.com/tour',
    'empty' => '',
]);

it('does not fetch previews on the edit form', function () {
    $idea = Idea::factory()->for($this->member->trip)->create(['created_by' => $this->member->id, 'description' => null])->fresh();

    ($this->form)(['idea' => $idea])
        ->set('url', 'https://example.com/tour')
        ->assertSet('description', '')
        ->assertSet('photoUrl', '');

    Http::assertNothingSent();
});

it('drops the preview photo on request and prefers an uploaded photo', function () {
    ($this->form)()
        ->set('url', 'https://example.com/tour')
        ->assertSee("Don't use this photo")
        ->call('dropPreviewPhoto')
        ->assertSet('photoUrl', '')
        ->assertDontSeeHtml('src="https://example.com/tour.png"')
        ->set('category', 'distillery')
        ->call('save')
        ->assertHasNoErrors();

    expect($this->member->trip->ideas()->sole()->image_path)->toBeNull();

    ($this->form)()
        ->set('photo', UploadedFile::fake()->create('mine.jpg', 10, 'image/jpeg'))
        ->set('url', 'https://example.com/tour')
        ->assertSet('photoUrl', '')
        ->set('photo', null)
        ->set('url', 'https://example.com/tour')
        ->set('photo', UploadedFile::fake()->create('mine.jpg', 10, 'image/jpeg'))
        ->assertDontSeeHtml('src="https://example.com/tour.png"')
        ->set('category', 'distillery')
        ->call('save')
        ->assertHasNoErrors();

    expect($this->member->trip->ideas()->latest('id')->first()->image_path)->toEndWith('.jpg');
});

it('rejects a non-http photo url on save', function (string $photoUrl) {
    ($this->form)()
        ->set('title', 'Skye')
        ->set('category', 'sight')
        ->set('photoUrl', $photoUrl)
        ->call('save')
        ->assertHasErrors('photoUrl');

    expect($this->member->trip->ideas()->count())->toBe(0);
    Http::assertNothingSent();
})->with(['file:///etc/passwd', 'ftp://example.com/a.png', 'https://example.com/'.str_repeat('a', 2048)]);

it('does not offer a preview photo that save would reject', function () {
    Http::swap(new Factory);
    Http::fake(['*' => Http::response(
        '<meta property="og:title" content="Long"><meta property="og:image" content="/'.str_repeat('a', 2048).'">',
        200,
        ['Content-Type' => 'text/html'],
    )]);

    ($this->form)()
        ->set('url', 'https://example.com/long')
        ->assertSet('title', 'Long')
        ->assertSet('photoUrl', '');
});

it('sends the link to the server when the field loses focus', function () {
    ($this->form)()->assertSeeHtml('wire:model.live.blur="url"');
});

it('drops the earlier preview photo when the link changes', function () {
    ($this->form)()
        ->set('url', 'https://example.com/tour')
        ->assertSet('photoUrl', 'https://example.com/tour.png')
        ->set('url', 'not a link')
        ->assertSet('photoUrl', '');
});
