<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Statamic\Facades\Blueprint;
use Statamic\Fields\Field;
use Statamic\Fields\Fields;
use Statamic\Fields\Fieldtype;
use UAMSWeb\Aether\Fieldtypes\Rules\FullMatchPattern;

/**
 * The `pattern` option on `Password`, `Username` and `Phone`, enforced on the server
 * through Statamic's real field validation (which pre-processes the value the way a
 * submission is): the whole value has to match, an unanchored pattern still has to
 * match in full, and an invalid pattern fails the field with a clear message
 * (UAMS-Web/aether-fieldtypes#175).
 *
 * @command  vendor/bin/pest tests/Integration/Fieldtypes/InputPatternEnforcementTest.php
 */

/**
 * The error messages for one submitted value under a field with this config.
 *
 * @param  array<string, mixed>  $config
 * @return list<string>
 */
function patternErrors(array $config, mixed $value): array
{
    /** @var Fields $fields */
    $fields = Blueprint::makeFromFields(['probe' => $config])->fields()->addValues(['probe' => $value]);

    try {
        $fields->validate();
    } catch (ValidationException $validationException) {
        /** @var list<string> $messages */
        $messages = $validationException->errors()['probe'] ?? [];

        return $messages;
    }

    return [];
}

it('accepts a value that matches the pattern in full', function (array $config, string $value): void {
    /** @var array<string, mixed> $config */
    expect(patternErrors($config, $value))->toBe([]);
})->with([
    'Password, anchored' => [['type' => 'password', 'pattern' => '^[A-Za-z0-9]{8,}$'], 'abcd1234'],
    'Password, unanchored' => [['type' => 'password', 'pattern' => '[A-Za-z0-9]{8,}'], 'abcd1234'],
    'Username, anchored' => [['type' => 'username', 'pattern' => '^[a-z0-9_]{3,20}$'], 'user_1'],
    'Username, unanchored' => [['type' => 'username', 'pattern' => '[a-z0-9_]{3,20}'], 'user_1'],
    'Phone, anchored' => [['type' => 'phone', 'preset' => 'tel-national', 'pattern' => '^\\+1501\\d{7}$'], '501-555-1234'],
    'Phone, unanchored' => [['type' => 'phone', 'preset' => 'tel-national', 'pattern' => '\\+1501\\d{7}'], '501-555-1234'],
]);

it('rejects a value that does not match the pattern in full', function (array $config, string $value): void {
    /** @var array<string, mixed> $config */
    expect(patternErrors($config, $value))->toContain(__('aether-fieldtypes::validation.pattern_mismatch'));
})->with([
    'Password, anchored' => [['type' => 'password', 'pattern' => '^[A-Za-z0-9]{8,}$'], 'abcd 123'],
    'Password, unanchored, a trailing character' => [['type' => 'password', 'pattern' => '[A-Za-z0-9]{8,}'], 'abcd1234!'],
    'Username, anchored' => [['type' => 'username', 'pattern' => '^[a-z0-9_]{3,20}$'], 'Us'],
    'Username, unanchored, a leading character' => [['type' => 'username', 'pattern' => '[a-z0-9_]{3,20}'], '-user_1'],
    'Phone, anchored' => [['type' => 'phone', 'preset' => 'tel-national', 'pattern' => '^\\+1501\\d{7}$'], '502-555-1234'],
    'Phone, unanchored' => [['type' => 'phone', 'preset' => 'tel-national', 'pattern' => '\\+1501\\d{7}'], '502-555-1234'],
]);

it('fails an invalid pattern with a clear message instead of passing', function (array $config): void {
    /** @var array<string, mixed> $config */
    Log::shouldReceive('error')->once();

    expect(patternErrors($config, '501-555-1234'))->toContain(__('aether-fieldtypes::validation.pattern_invalid'));
})->with([
    'Password' => [['type' => 'password', 'pattern' => '[a-']],
    'Username' => [['type' => 'username', 'pattern' => '(unclosed']],
    'Phone' => [['type' => 'phone', 'preset' => 'tel-national', 'pattern' => '[a-']],
]);

it('adds no pattern rule when no pattern is configured', function (string $type): void {
    /** @var Field $field */
    $field = Blueprint::makeFromFields(['probe' => ['type' => $type]])->fields()->get('probe');
    /** @var Fieldtype $fieldtype */
    $fieldtype = $field->fieldtype();
    $rules = $fieldtype->rules();

    expect(array_filter($rules, static fn (mixed $rule): bool => $rule instanceof FullMatchPattern))->toBe([]);
})->with(['password', 'username', 'phone']);

it('does not apply a Phone preset default pattern to the normalized value', function (string $preset, string $value): void {
    $pattern = $preset === 'tel'
        ? '^\\+?\\d{1,3}[- ]?\\(?\\d{3}\\)?[- ]?\\d{3}[- ]?\\d{4}$'
        : '^\\(?\\d{3}\\)?[- ]?\\d{3}[- ]?\\d{4}$';

    expect(patternErrors(['type' => 'phone', 'preset' => $preset, 'pattern' => $pattern], $value))->toBe([]);
})->with([
    'national' => ['tel-national', '501-555-1234'],
    'international' => ['tel', '+1 501-555-1234'],
]);
