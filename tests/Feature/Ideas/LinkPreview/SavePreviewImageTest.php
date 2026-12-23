<?php

use App\Actions\SaveIdea;
use App\Models\Idea;
use App\Models\Member;
use App\Support\SafeFetch;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->app->instance(SafeFetch::class, new SafeFetch(fn (string $host): array => ['93.184.216.34']));
    $this->member = Member::factory()->create();
    $this->data = ['category' => 'sight', 'title' => 'Skye'];
});

it('copies a jpg, png or webp preview image to the photos disk under a random name', function (string $base64, string $extension) {
    $bytes = base64_decode($base64);
    // The header and the URL both lie: only the bytes decide.
    Http::fake(['*' => Http::response($bytes, 200, ['Content-Type' => 'text/html'])]);

    $idea = app(SaveIdea::class)->handle($this->member->trip, $this->member, $this->data, photoUrl: 'https://example.com/pic.gif');

    expect($idea->fresh()->image_path)->toMatch('#^ideas/[A-Za-z0-9]{40}\.'.$extension.'$#')
        ->and(Storage::disk('public')->get($idea->image_path))->toBe($bytes);
})->with([
    'jpg' => ['/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=', 'jpg'],
    'png' => ['iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', 'png'],
    'webp' => ['UklGRhoAAABXRUJQVlA4TA0AAAAvAAAAEAcQERGIiP4HAA==', 'webp'],
]);

it('ignores the preview image when a photo is uploaded', function () {
    Http::fake();
    $photo = UploadedFile::fake()->create('p.jpg', 100, 'image/jpeg');

    $idea = app(SaveIdea::class)->handle($this->member->trip, $this->member, $this->data, $photo, photoUrl: 'https://example.com/pic.png');

    expect($idea->fresh()->image_path)->toEndWith('.jpg')
        ->and(Storage::disk('public')->allFiles())->toBe([$idea->image_path]);
    Http::assertNothingSent();
});

it('ignores the preview image when the photo is being removed or the idea already has one', function (bool $removePhoto) {
    Http::fake();
    $idea = Idea::factory()->for($this->member->trip)->create(['created_by' => $this->member->id, 'image_path' => 'ideas/old.jpg']);

    app(SaveIdea::class)->handle($this->member->trip, $this->member, $this->data, removePhoto: $removePhoto, idea: $idea, photoUrl: 'https://example.com/pic.png');

    expect($idea->fresh()->image_path)->toBe($removePhoto ? null : 'ideas/old.jpg');
    Http::assertNothingSent();
})->with([true, false]);

it('saves the idea without a photo when the image is not a real image, too large or refused', function (string $url, string $body) {
    Http::fake(['*' => Http::response($body, 200, ['Content-Type' => 'image/png'])]);

    $idea = app(SaveIdea::class)->handle($this->member->trip, $this->member, $this->data, photoUrl: $url);

    expect($idea->fresh()->image_path)->toBeNull()
        ->and(Storage::disk('public')->allFiles())->toBe([]);
})->with([
    'html' => ['https://example.com/pic.png', '<html>not an image</html>'],
    'gif' => ['https://example.com/pic.png', "GIF89a\x01\x00\x01\x00\x00\x00\x00;"],
    'empty' => ['https://example.com/pic.png', ''],
    'too large' => ['https://example.com/pic.png', "\x89PNG\r\n\x1a\n\x00\x00\x00\x0dIHDR".str_repeat("\0", 5 * 1024 * 1024)],
    'refused address' => ['http://127.0.0.1/pic.png', "\x89PNG\r\n\x1a\n\x00\x00\x00\x0dIHDR"],
]);

it('saves the idea without a photo when the download fails or times out', function (Closure $response) {
    Http::fake(['*' => $response()]);

    $idea = app(SaveIdea::class)->handle($this->member->trip, $this->member, $this->data, photoUrl: 'https://example.com/pic.png');

    expect($idea->exists)->toBeTrue()
        ->and($idea->fresh()->image_path)->toBeNull()
        ->and(Storage::disk('public')->allFiles())->toBe([]);
})->with([
    'connection failure or timeout' => [fn () => Http::failedConnection('cURL error 28: Operation timed out')],
    'server error' => [fn () => Http::response('Server Error', 500)],
    'redirect to nowhere' => [fn () => Http::response('', 302)],
]);
