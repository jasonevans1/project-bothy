<?php

use App\Livewire\RequestLoginLink;
use App\Models\LoginToken;
use App\Models\Member;
use App\Models\Trip;
use App\Models\User;
use App\Notifications\LoginLink;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutDefer();
    Notification::fake();
});

function memberUser(): User
{
    return Member::factory()->for(Trip::factory())->create()->user;
}

function requestLink(string $email)
{
    return Livewire::test(RequestLoginLink::class)->set('email', $email)->call('send');
}

test('AC7: a login link is emailed and expires in 15 minutes', function () {
    $this->freezeTime();
    $user = memberUser();

    requestLink($user->email)->assertSee('Check your email');

    Notification::assertSentTo($user, LoginLink::class, function (LoginLink $n) {
        parse_str(parse_url($n->url, PHP_URL_QUERY), $q);
        $path = parse_url($n->url, PHP_URL_PATH);

        return str_starts_with($path, '/login/')
            && (int) $q['expires'] === now()->addMinutes(15)->getTimestamp()
            && $this->get($n->url)->isOk();
    });
    expect(LoginToken::first()->expires_at->getTimestamp())->toBe(now()->addMinutes(15)->getTimestamp());
});

test('AC8: an unknown email sees the same message and no email is sent', function () {
    requestLink('nobody@example.com')->assertSee('Check your email');

    Notification::assertNothingSent();
    expect(LoginToken::count())->toBe(0);
});

test('AC11: login links are limited to 5 per email per 15 minutes', function () {
    $user = memberUser();

    foreach (range(1, 5) as $i) {
        requestLink($user->email)->assertHasNoErrors();
    }

    requestLink($user->email)->assertHasErrors('email')->assertSee('Too many requests, try again in 15 minutes');
    Notification::assertSentToTimes($user, LoginLink::class, 5);
});

test('it applies the same limit and message to unknown emails', function () {
    foreach (range(1, 5) as $i) {
        requestLink('nobody@example.com');
    }

    requestLink('nobody@example.com')->assertHasErrors('email')->assertSee('Too many requests, try again in 15 minutes');
});

test('it sends nothing to a user who has been removed from every trip', function () {
    $member = Member::factory()->for(Trip::factory())->create();
    $member->delete();

    requestLink($member->user->email)->assertSee('Check your email');

    Notification::assertNothingSent();
});

test('it finds the user whatever the case or spacing of the email', function () {
    $user = memberUser();

    requestLink('  '.strtoupper($user->email).' ');

    Notification::assertSentTo($user, LoginLink::class);
});

test('it stores only a hash of the token', function () {
    $user = memberUser();

    requestLink($user->email);

    Notification::assertSentTo($user, LoginLink::class, function (LoginLink $n) {
        $path = parse_url($n->url, PHP_URL_PATH);
        $token = substr($path, strlen('/login/'));

        return LoginToken::first()->token_hash === hash('sha256', $token)
            && LoginToken::where('token_hash', $token)->doesntExist();
    });
});
