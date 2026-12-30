<?php

declare(strict_types=1);

use UAMSWeb\Aether\Fieldtypes\Support\LinkEnding;

/**
 * The ending a Link field stores after an entry's ID (UAMS-Web/aether-fieldtypes#400).
 *
 * @command vendor/bin/pest tests/Unit/LinkEndingTest.php
 */
covers(LinkEnding::class);

it('splits a reference into the ID and the ending', function (string $reference, string $id, string $ending): void {
    expect(LinkEnding::split($reference))->toBe([$id, $ending]);
})->with([
    ['abc', 'abc', ''],
    ['abc#hours', 'abc', '#hours'],
    ['abc?type=x', 'abc', '?type=x'],
    ['abc?type=x#hours', 'abc', '?type=x#hours'],
    ['abc hours', 'abc', ' hours'],
]);

it('accepts a query, a fragment or both', function (string $ending): void {
    expect(LinkEnding::isValid($ending))->toBeTrue();
})->with(['#hours', '?type=x', '?type=x#hours', '#café', '?a=1&b[]=2']);

it('refuses anything else', function (string $ending): void {
    expect(LinkEnding::isValid($ending))->toBeFalse();
})->with(['', '#', '?', 'hours', ' hours', ' #hours', '#two words', '#a"b', "#a'b", '#<b>', '#a`b', '#a\\b', "#a\n", '#a#b', '/page']);

it('adds the ending to an address', function (string $url, string $ending, string $expected): void {
    expect(LinkEnding::append($url, $ending))->toBe($expected);
})->with([
    ['/visit', '#hours', '/visit#hours'],
    ['/visit', '?type=x', '/visit?type=x'],
    ['/visit', '?type=x#hours', '/visit?type=x#hours'],
    ['/visit?a=1', '?type=x', '/visit?a=1&type=x'],
    ['/visit?a=1#top', '#hours', '/visit?a=1#hours'],
    ['/visit#top', '?type=x', '/visit?type=x#top'],
    ['https://example.com/visit', '#hours', 'https://example.com/visit#hours'],
]);
