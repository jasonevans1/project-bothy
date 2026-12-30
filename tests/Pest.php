<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Acceptance');

foreach (glob(__DIR__.'/Acceptance/Support/*.php') ?: [] as $acceptanceSupportFile) {
    require_once $acceptanceSupportFile;
}

/** Asserts on the text a person reads: tags dropped, whitespace collapsed, so "Group score" and its number match across elements. */
Testable::macro('assertSeeVisible', function (string ...$phrases) {
    $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', $this->html())), ENT_QUOTES | ENT_HTML5)) ?? '');

    foreach ($phrases as $phrase) {
        expect($text)->toContain($phrase);
    }

    return $this;
});
