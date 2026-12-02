<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Log;
use UAMSWeb\Aether\Fieldtypes\Rules\FullMatchPattern;

covers(FullMatchPattern::class);

/**
 * Behavior of the full-match pattern rule (`FullMatchPattern`): the whole value has
 * to match the configured pattern, whether or not the pattern carries anchors, and a
 * pattern that cannot be compiled fails the field with a clear message instead of
 * passing it.
 *
 * @command  vendor/bin/pest tests/Integration/Rules/FullMatchPatternTest.php
 */

/**
 * Run the rule and return every message it failed with.
 *
 * @return list<mixed>
 */
function fullMatchPatternMessages(string $pattern, mixed $value): array
{
    $messages = [];

    new FullMatchPattern($pattern)->validate('code', $value, function (mixed $message) use (&$messages): void {
        $messages[] = $message;
    });

    return $messages;
}

it('accepts a value that matches the pattern in full', function (string $pattern, string $value): void {
    expect(fullMatchPatternMessages($pattern, $value))->toBe([]);
})->with([
    'anchored' => ['^[a-z]{3,8}$', 'abcde'],
    'unanchored' => ['[a-z]{3,8}', 'abcde'],
    'alternation, first branch' => ['a|bc', 'a'],
    'alternation, second branch' => ['a|bc', 'bc'],
    'a literal tilde' => ['a~b', 'a~b'],
    'an escaped tilde' => ['a\\~b', 'a~b'],
    'an escaped backslash before a tilde' => ['a\\\\~b', 'a\\~b'],
    'a non-ASCII character' => ['caf.', 'café'],
]);

it('rejects a value that does not match the pattern in full', function (string $pattern, string $value): void {
    expect(fullMatchPatternMessages($pattern, $value))->toBe([__('aether-fieldtypes::validation.pattern_mismatch')]);
})->with([
    'anchored, wrong characters' => ['^[a-z]+$', 'abc1'],
    'unanchored, a longer value' => ['[a-z]+', 'abc1'],
    'unanchored, a prefix' => ['[a-z]+', '1abc'],
    'unanchored, a substring in the middle' => ['abc', '1abc1'],
    'alternation, a partial branch' => ['a|bc', 'ab'],
    'a trailing newline' => ['[a-z]+', "abc\n"],
    'invalid UTF-8' => ['.+', "\xC3\x28"],
]);

it('fails an invalid pattern with a clear message and logs it', function (): void {
    Log::shouldReceive('error')->once()->withArgs(
        fn (string $message, array $context): bool => str_contains($message, 'not a valid regular expression')
            && $context['attribute'] === 'code'
            && $context['pattern'] === '[a-'
            && is_string($context['error'])
            && $context['error'] !== ''
    );

    expect(fullMatchPatternMessages('[a-', 'abc'))->toBe([__('aether-fieldtypes::validation.pattern_invalid')]);
});

it('skips an empty value so that `required` decides', function (mixed $value): void {
    expect(fullMatchPatternMessages('^[a-z]+$', $value))->toBe([]);
})->with([
    'null' => [null],
    'empty string' => [''],
]);

it('compiles the pattern with its delimiter escaped', function (): void {
    expect(new FullMatchPattern('a~b')->expression())->toBe('~^(?:a\\~b)$~Du')
        ->and(new FullMatchPattern('a\\~b')->expression())->toBe('~^(?:a\\~b)$~Du');
});
