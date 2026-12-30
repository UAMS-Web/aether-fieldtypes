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
})->with(['#hours', '?type=x', '?type=x#hours', '#café', '#a%20b', '?a=1&b[]=2', '#a"b', "?q=o'clock"]);

it('refuses anything else', function (string $ending): void {
    expect(LinkEnding::isValid($ending))->toBeFalse();
})->with(['', '#', '?', 'hours', ' hours', ' #hours', '#two words', '#<b>', '#a`b', '#a\\b', "#a\n", '#a#b', '/page', '#100%', '#%zz', '?a={1}', '?a|b', '#a^b']);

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

it('names the part of an ending it refuses', function (string $ending, ?string $part): void {
    expect(LinkEnding::refusedPart($ending))->toBe($part);
})->with([
    ['?a b', 'query'],
    ['?a b#hours', 'query'],
    ['?a=1#two words', 'fragment'],
    ['#two words', 'fragment'],
    ['#', 'fragment'],
    ['?#a b', 'fragment'],
    [' hours', null],
    ['/page', null],
]);

it('encodes the quotes it adds to an address', function (): void {
    expect(LinkEnding::append('/visit', '?q=o\'clock#say"hi"'))->toBe('/visit?q=o%27clock#say%22hi%22');
});
