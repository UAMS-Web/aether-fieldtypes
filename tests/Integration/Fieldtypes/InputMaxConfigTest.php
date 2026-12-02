<?php

declare(strict_types=1);

use Statamic\Fields\Field;
use Statamic\Fields\Fieldtype;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Floatval;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Integer;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Month;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Week;

/**
 * Tests that the `max` option of the Input trait is offered and reaches the Control Panel
 * component for the four fieldtypes a maximum bounds (UAMS-Web/aether-fieldtypes#126 decided
 * it is not internal).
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
        'Floatval' => [Floatval::class, 'floatval', 0.5, 9.5],
    ];
}

it('offers max as a visible, non-internal config field', function (string $class): void {
    // Read the max field as the Control Panel's config form receives it
    $fieldtype = new $class;
    $max = $fieldtype->configFields()->get('max');

    expect($max)->toBeInstanceOf(Field::class);

    /** @var Field $max */
    $config = $max->config();

    expect($config)->not->toHaveKey('internal')
        ->and($config['visibility'] ?? 'visible')->not->toBe('hidden')
        ->and($config['type'] ?? null)->not->toBe('hidden');
})->with(fn (): array => array_map(fn (array $case): array => [$case[0]], inputMaxFieldtypes()));

it('passes a configured max and min through to the Control Panel component', function (string $class, string $handle, string|int|float $min, string|int|float $max): void {
    // Bind the fieldtype to a field with both bounds set
    /** @var Fieldtype $fieldtype */
    $fieldtype = new $class;
    $fieldtype->setField(new Field('bounded', ['type' => $handle, 'min' => $min, 'max' => $max]));

    /** @var array<string, mixed> $config */
    $config = $fieldtype->preload()['config'];

    expect($config['max'] ?? null)->toBe($max)
        ->and($config['min'] ?? null)->toBe($min);
})->with(fn (): array => inputMaxFieldtypes());
