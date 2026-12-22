<?php

use App\Actions\SendLoginLink;
use App\Models\LoginToken;
use App\Models\Member;
use App\Models\Trip;
use App\Models\User;
use App\Notifications\LoginLink;
use Illuminate\Support\Facades\Notification;

/** @return array{0: User, 1: string} */
function userWithLink(): array
{
    Notification::fake();
    $member = Member::factory()->for(Trip::factory())->create();
    app(SendLoginLink::class)->handle($member->user->email);

    $url = '';
    Notification::assertSentTo($member->user, LoginLink::class, function (LoginLink $n) use (&$url) {
        $url = $n->url;

        return true;
    });

    return [$member->user, $url];
}

test('AC9: continuing from a valid link logs in with a 30-day remember cookie and reaches the trip home', function () {
    [$user, $url] = userWithLink();

    $this->get($url)->assertOk()->assertSee('Continue');
    $response = $this->post($url)->assertRedirect(route('home'));

    $this->assertAuthenticatedAs($user);
    $cookie = collect($response->headers->getCookies())->first(fn ($c) => str_starts_with($c->getName(), 'remember_web_'));
    expect($cookie)->not->toBeNull()
        ->and($cookie->getExpiresTime())->toBe(now()->addDays(30)->getTimestamp());
});

test('AC10: an expired or used link shows the invalid page with a button to request a new one', function () {
    [, $url] = userWithLink();
    $this->post($url);
    auth()->logout();

    $this->get($url)->assertForbidden()->assertSee('Request a new link')->assertSee(route('login'));

    [, $url2] = userWithLink();
    $this->travel(16)->minutes();
    $this->get($url2)->assertForbidden()->assertSee('Request a new link');
    $this->post($url2)->assertForbidden();
    $this->assertGuest();
});

test('it does not use up the link when it is only opened', function () {
    [, $url] = userWithLink();

    $this->get($url);

    expect(LoginToken::whereNull('used_at')->count())->toBe(1);
    $this->assertGuest();
});

test('it rejects a link with a changed token or signature', function () {
    [, $url] = userWithLink();
    $path = parse_url($url, PHP_URL_PATH);

    $changed = substr($path, 0, -1).(str_ends_with($path, 'x') ? 'y' : 'x');

    $this->get(str_replace($path, $changed, $url))->assertForbidden();
    $this->post($url.'x')->assertForbidden();
    $this->assertGuest();
});

test('it logs in only once when the same link is submitted twice', function () {
    [, $url] = userWithLink();

    $this->post($url)->assertRedirect(route('home'));
    auth()->logout();
    $this->post($url)->assertForbidden();
    $this->assertGuest();
});

test('it keeps a returning user logged in from the remember cookie alone', function () {
    [$user, $url] = userWithLink();
    $response = $this->post($url);
    $cookie = collect($response->headers->getCookies())->first(fn ($c) => str_starts_with($c->getName(), 'remember_web_'));

    // Logging out would rotate the remember token, so just drop the session.
    $this->flushSession();
    auth()->forgetGuards();
    $this->withUnencryptedCookie($cookie->getName(), $cookie->getValue())->get(route('home'))->assertRedirect();
    $this->assertAuthenticatedAs($user);
});

test('it rejects a valid link once the user has been removed from every trip', function () {
    [$user, $url] = userWithLink();
    $user->memberships()->delete();

    $this->post($url)->assertForbidden();
    $this->assertGuest();
});
