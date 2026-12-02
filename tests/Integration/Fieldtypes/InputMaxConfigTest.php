<?php

declare(strict_types=1);

use Statamic\Fields\Field;
use Statamic\Fields\Fieldtype;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Floatval;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Hidden;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Identifier;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Integer;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Month;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Text;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Time;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Week;

/**
 * Tests that the `max` option of the Input trait is offered and reaches the Control Panel
 * component for the four fieldtypes a maximum bounds (UAMS-Web/aether-fieldtypes#126 decided
 * it is not internal), and that `min` and `max` stay out of preload on a fieldtype that
 * hides them.
 *
 * @command  vendor/bin/pest tests/Integration/Fieldtypes/InputMaxConfigTest.php
 */

/**
 * The four fieldtypes, each with a min and max in its own value format.
 *
 * @return array<string, array{class-string<Fieldtype>, string, string|int|float, string|int|float}>
 */
function inputMaxFieldtypes(): array
{
    return [
        'Month' => [Month::class, 'month', '2020-01', '2030-12'],
        'Week' => [Week::class, 'week', '2020-W01', '2030-W52'],
        'Integer' => [Integer::class, 'integer', 1, 10],
        'Floatval' => [Floatval::class, 'float', 0.5, 9.5],
    ];
}

/**
 * Build one of the four fieldtypes.
 *
 * @param  string  $class  Fieldtype class from the dataset
 */
function inputMaxFieldtype(string $class): Fieldtype
{
    $fieldtype = new $class;

    if (! $fieldtype instanceof Fieldtype) {
        throw new RuntimeException("{$class} is not a fieldtype");
    }

    return $fieldtype;
}

it('offers max as a visible, non-internal config field', function (string $class): void {
    // Read the max field as the Control Panel's config form receives it
    $max = inputMaxFieldtype($class)->configFields()->get('max');

    expect($max)->toBeInstanceOf(Field::class);

    /** @var Field $max */
    $config = $max->config();

    expect($config)->not->toHaveKey('internal')
        ->and($config['visibility'] ?? 'visible')->not->toBe('hidden')
        ->and($config['type'] ?? null)->not->toBe('hidden');
})->with(fn (): array => array_map(fn (array $case): array => [$case[0]], inputMaxFieldtypes()));

it('passes a configured max and min through to the Control Panel component', function (string $class, string $handle, string|int|float $min, string|int|float $max): void {
    // Bind the fieldtype to a field with both bounds set
    $fieldtype = inputMaxFieldtype($class);
    $fieldtype->setField(new Field('bounded', ['type' => $handle, 'min' => $min, 'max' => $max]));

    $config = mustBeArray(mustBeArray($fieldtype->preload(), 'the preload payload')['config'] ?? null, 'the preload config');

    expect($config['max'] ?? null)->toBe($max)
        ->and($config['min'] ?? null)->toBe($min);
})->with(fn (): array => inputMaxFieldtypes());

it('keeps min and max out of preload on a fieldtype that hides them', function (string $class, string $handle): void {
    // Bind a fieldtype that hides both bounds to a field that sets them anyway
    $fieldtype = inputMaxFieldtype($class);
    $fieldtype->setField(new Field('bounded', ['type' => $handle, 'min' => 1, 'max' => 9]));

    $config = mustBeArray(mustBeArray($fieldtype->preload(), 'the preload payload')['config'] ?? null, 'the preload config');

    expect($config)->not->toHaveKey('max')
        ->and($config)->not->toHaveKey('min');
})->with([
    'Hidden' => [Hidden::class, 'hidden'],
    'Identifier' => [Identifier::class, 'identifier'],
    'Text' => [Text::class, 'text'],
    'Time' => [Time::class, 'time'],
]);
