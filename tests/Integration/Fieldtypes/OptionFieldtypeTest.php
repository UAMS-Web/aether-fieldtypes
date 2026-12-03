<?php

declare(strict_types=1);

use Statamic\Fields\Field;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Option;

/**
 * Tests for UAMSWeb\Aether\Fieldtypes\Fieldtypes\Option — the Gravity Forms option-field analog.
 *
 * Covers the server-side `process()` normalization (authoritative line-total
 * recomputation for single drop-down / radio and multiple checkbox modes), the
 * `extraRenderableFieldData()` currency formatting consumed by
 * `option.antlers.html`, and the enable flags that make the fieldtype
 * selectable in form blueprints.
 *
 * Mutation: the survivors recorded on #67 (Linux run 47150131198, without --covered-only) are killed here; the confirming run is #68.
 *
 * @command  vendor/bin/pest tests/Integration/Fieldtypes/OptionFieldtypeTest.php
 */

/**
 * Build an Option fieldtype bound to a field with the given config.
 *
 * @param  array<string, mixed>  $config
 */
function optionFieldtypeForConfig(array $config): Option
{
    $field = new Field('rate_option', ['type' => 'option', ...$config]);

    /** @var Option $fieldtype */
    $fieldtype = $field->fieldtype();
    $fieldtype->setField($field);

    return $fieldtype;
}

it('is selectable in forms and uses the option component', function (): void {
    $fieldtype = optionFieldtypeForConfig(['input_type' => 'select', 'options' => [['key' => 'a', 'price' => 10]]]);

    expect($fieldtype->selectableInForms())->toBeTrue();
    expect($fieldtype->component())->toBe('option');
});

it('uses the selected option price when processing a single selection', function (): void {
    $fieldtype = optionFieldtypeForConfig([
        'input_type' => 'select',
        'options' => [
            ['key' => 'first', 'label' => 'First Choice', 'price' => 42.13],
            ['key' => 'second', 'label' => 'Second Choice', 'price' => 13.42],
        ],
    ]);

    $out = $fieldtype->process(['key' => 'second', 'line_total' => '0']);

    expect(data_get($out, 'input_type'))->toBe('select');
    expect(data_get($out, 'key'))->toBe('second');
    expect(data_get($out, 'label'))->toBe('Second Choice');
    expect(data_get($out, 'price'))->toBe(13.42);
    expect(data_get($out, 'line_total'))->toBe(13.42);
});

it('recomputes and ignores a tampered line total for a single selection', function (): void {
    $fieldtype = optionFieldtypeForConfig([
        'input_type' => 'radio',
        'options' => [['key' => 'a', 'price' => 25]],
    ]);

    // A tampered hidden line_total must not survive — the server recomputes.
    $out = $fieldtype->process(['key' => 'a', 'line_total' => '999999']);

    expect(data_get($out, 'input_type'))->toBe('radio');
    expect(data_get($out, 'line_total'))->toBe(25.0);
});

it('returns null for no or unknown single selection', function (): void {
    $fieldtype = optionFieldtypeForConfig([
        'input_type' => 'select',
        'options' => [['key' => 'a', 'price' => 5]],
    ]);

    expect($fieldtype->process(['key' => '']))->toBeNull();
    expect($fieldtype->process(['key' => 'ghost']))->toBeNull();
    expect($fieldtype->process([]))->toBeNull();
    expect($fieldtype->process(null))->toBeNull();
});

it('supports negative prices for a single selection', function (): void {
    // Gravity Forms permits negative option prices (credits / discounts).
    $fieldtype = optionFieldtypeForConfig([
        'input_type' => 'select',
        'options' => [['key' => 'credit', 'price' => -150]],
    ]);

    $out = $fieldtype->process(['key' => 'credit']);

    expect(data_get($out, 'line_total'))->toBe(-150.0);
});

it('sums selected checkbox prices when processing multiple selections', function (): void {
    $fieldtype = optionFieldtypeForConfig([
        'input_type' => 'checkbox',
        'options' => [
            ['key' => 'a', 'label' => 'A', 'price' => 25],
            ['key' => 'b', 'label' => 'B', 'price' => 50],
            ['key' => 'c', 'label' => 'C', 'price' => 150],
        ],
    ]);

    $out = $fieldtype->process(['keys' => ['a', 'c'], 'line_total' => '0']);

    expect(data_get($out, 'input_type'))->toBe('checkbox');
    expect(data_get($out, 'keys'))->toBe(['a', 'c']);
    expect(data_get($out, 'line_total'))->toBe(175.0);
    expect(data_get($out, 'selections.0.label'))->toBe('A');
    expect(data_get($out, 'selections.1.price'))->toBe(150.0);
});

it('skips unknown keys when processing multiple selections', function (): void {
    $fieldtype = optionFieldtypeForConfig([
        'input_type' => 'checkbox',
        'options' => [['key' => 'a', 'price' => 25]],
    ]);

    // A tampered key is ignored; the known one still contributes.
    $out = $fieldtype->process(['keys' => ['a', 'ghost']]);

    expect(data_get($out, 'keys'))->toBe(['a']);
    expect(data_get($out, 'line_total'))->toBe(25.0);
});

it('returns null when nothing is selected for multiple selections', function (): void {
    $fieldtype = optionFieldtypeForConfig([
        'input_type' => 'checkbox',
        'options' => [['key' => 'a', 'price' => 25]],
    ]);

    expect($fieldtype->process(['keys' => []]))->toBeNull();
    expect($fieldtype->process(['keys' => ['ghost']]))->toBeNull();
    expect($fieldtype->process(['keys' => 'a']))->toBeNull();
});

it('maps options with a label fallback in extra renderable field data', function (): void {
    $fieldtype = optionFieldtypeForConfig([
        'input_type' => 'select',
        'options' => [
            ['key' => 'with_label', 'label' => 'Pretty Label', 'price' => 42.13],
            ['key' => 'no_label', 'price' => -25],
        ],
    ]);

    $options = $fieldtype->extraRenderableFieldData()['option_choices'];

    expect(data_get($options, '0.label'))->toBe('Pretty Label');
    expect(data_get($options, '0.formatted_price'))->toBe('$42.13');
    expect(data_get($options, '0.price'))->toBe(42.13);

    // Missing label falls back to the option key; negative prices keep the
    // sign outside the currency symbol.
    expect(data_get($options, '1.label'))->toBe('no_label');
    expect(data_get($options, '1.formatted_price'))->toBe('-$25.00');
});

it('defines the option settings config fields', function (): void {
    $fieldtype = optionFieldtypeForConfig(['input_type' => 'select', 'options' => [['key' => 'a', 'price' => 10]]]);

    /** @var array<int, array<string, mixed>> $items */
    $items = (fn (): array => $this->configFieldItems())->call($fieldtype);

    expect($items)->toBe([
        [
            'display' => __('Option Settings'),
            'fields' => [
                'input_type' => [
                    'display' => __('Field Type'),
                    'type' => 'radio',
                    'instructions' => __('How the option choices are presented to the user.'),
                    'options' => [
                        'select' => __('Drop Down'),
                        'radio' => __('Radio Buttons'),
                        'checkbox' => __('Checkboxes'),
                    ],
                    'default' => 'select',
                    'validate' => ['required'],
                ],
                'product_field' => [
                    'display' => __('Product Field'),
                    'type' => 'text',
                    'instructions' => __('The handle of the Product field whose price these options modify.'),
                    'validate' => ['required'],
                ],
                'options' => [
                    'display' => __('Option Choices'),
                    'type' => 'grid',
                    'mode' => 'stacked',
                    'add_row' => 'Add Option',
                    'fields' => [
                        ['handle' => 'key', 'field' => ['type' => 'text', 'display' => 'Key', 'validate' => ['required']]],
                        ['handle' => 'label', 'field' => ['type' => 'text', 'display' => 'Label (Optional)']],
                        ['handle' => 'price', 'field' => [
                            'type' => 'currency',
                            'display' => 'Price',
                            'instructions' => 'Amount added to (or subtracted from) the product price and form Total when this option is selected.',
                            'validate' => ['required'],
                        ]],
                    ],
                    'validate' => ['required'],
                ],
            ],
        ],
    ]);
});

it('uses the shopping bag icon and preloads the resolved field config', function (): void {
    $fieldtype = optionFieldtypeForConfig(['input_type' => 'radio', 'options' => [['key' => 'a', 'price' => 10]]]);

    expect($fieldtype->icon())->toBe('shopping-bag-tag')
        ->and($fieldtype->preload())->toBe(['config' => $fieldtype->config()])
        ->and(data_get($fieldtype->preload(), 'config.input_type'))->toBe('radio');
});

it('maps option rows with missing, string and non-numeric values in extra renderable field data', function (): void {
    $fieldtype = optionFieldtypeForConfig([
        'input_type' => 'select',
        'options' => [
            ['label' => 'No Key', 'price' => 5],
            ['key' => 'no_price'],
            ['key' => 'string_price', 'price' => '42.13'],
            ['key' => 'not_numeric', 'price' => 'abc'],
            [],
        ],
    ]);

    expect($fieldtype->extraRenderableFieldData())->toBe([
        'option_choices' => [
            ['key' => '', 'label' => 'No Key', 'price' => 5.0, 'formatted_price' => '$5.00'],
            ['key' => 'no_price', 'label' => 'no_price', 'price' => 0.0, 'formatted_price' => '$0.00'],
            ['key' => 'string_price', 'label' => 'string_price', 'price' => 42.13, 'formatted_price' => '$42.13'],
            ['key' => 'not_numeric', 'label' => 'not_numeric', 'price' => 0.0, 'formatted_price' => '$0.00'],
            ['key' => '', 'label' => '', 'price' => 0.0, 'formatted_price' => '$0.00'],
        ],
    ]);
});

it('formats zero and fractions on either side of zero', function (mixed $price, string $expected): void {
    $fieldtype = optionFieldtypeForConfig(['input_type' => 'select', 'options' => [['key' => 'a', 'price' => $price]]]);

    expect(data_get($fieldtype->extraRenderableFieldData(), 'option_choices.0.formatted_price'))->toBe($expected);
})->with([
    'zero' => [0, '$0.00'],
    'fraction below zero' => [-0.5, '-$0.50'],
    'fraction above zero' => [0.5, '$0.50'],
    'negative numeric string' => ['-1.25', '-$1.25'],
]);

it('stores the full single selection with a string price and two-decimal rounding', function (): void {
    $fieldtype = optionFieldtypeForConfig([
        'input_type' => 'radio',
        'options' => [['key' => 'a', 'label' => 'Choice A', 'price' => '1.234']],
    ]);

    expect($fieldtype->process(['key' => 'a']))->toBe([
        'input_type' => 'radio',
        'key' => 'a',
        'label' => 'Choice A',
        'price' => 1.234,
        'line_total' => 1.23,
    ]);
});

it('labels a single selection with its key when the option has no label', function (): void {
    $fieldtype = optionFieldtypeForConfig(['input_type' => 'select', 'options' => [['key' => 'a', 'price' => 2]]]);

    expect(data_get($fieldtype->process(['key' => 'a']), 'label'))->toBe('a');
});

it('prices a single option at zero when its price is missing or not numeric', function (array $option): void {
    $fieldtype = optionFieldtypeForConfig(['input_type' => 'select', 'options' => [$option]]);

    $out = $fieldtype->process(['key' => 'a']);

    expect(data_get($out, 'price'))->toBe(0.0)
        ->and(data_get($out, 'line_total'))->toBe(0.0);
})->with([
    'missing' => [['key' => 'a']],
    'not numeric' => [['key' => 'a', 'price' => 'abc']],
]);

it('stores a numeric input type as a string and a non-scalar one as empty', function (mixed $inputType, string $expected): void {
    $fieldtype = optionFieldtypeForConfig(['input_type' => $inputType, 'options' => [['key' => 'a', 'price' => 1]]]);

    expect(data_get($fieldtype->process(['key' => 'a']), 'input_type'))->toBe($expected);
})->with([
    'integer' => [5, '5'],
    'array' => [['x'], ''],
]);

it('selects nothing for an empty or missing single key even when an option has an empty key', function (array $data): void {
    $fieldtype = optionFieldtypeForConfig(['input_type' => 'select', 'options' => [['key' => '', 'price' => 5]]]);

    expect($fieldtype->process($data))->toBeNull();
})->with([
    'empty key' => [['key' => '']],
    'missing key' => [[]],
]);

it('matches an integer single key against a string option key', function (): void {
    $fieldtype = optionFieldtypeForConfig(['input_type' => 'select', 'options' => [['key' => '5', 'price' => 5]]]);

    expect(data_get($fieldtype->process(['key' => 5]), 'key'))->toBe('5');
});

it('reads a non-scalar single key as the empty key', function (): void {
    $fieldtype = optionFieldtypeForConfig([
        'input_type' => 'select',
        'options' => [['key' => '', 'label' => 'Empty Key', 'price' => 5]],
    ]);

    expect(data_get($fieldtype->process(['key' => ['x']]), 'label'))->toBe('Empty Key');
});

it('selects nothing when the configured options are not a list', function (): void {
    $fieldtype = optionFieldtypeForConfig(['input_type' => 'select', 'options' => 'not a list']);

    expect($fieldtype->process(['key' => 'a']))->toBeNull();
});

it('stores the full multiple selection with string prices and two-decimal rounding', function (): void {
    $fieldtype = optionFieldtypeForConfig([
        'input_type' => 'checkbox',
        'options' => [
            ['key' => 'a', 'label' => 'Choice A', 'price' => '1.234'],
            ['key' => 'b', 'price' => '2'],
        ],
    ]);

    expect($fieldtype->process(['keys' => ['a', 'b']]))->toBe([
        'input_type' => 'checkbox',
        'keys' => ['a', 'b'],
        'selections' => [
            ['key' => 'a', 'label' => 'Choice A', 'price' => 1.234],
            ['key' => 'b', 'label' => 'b', 'price' => 2.0],
        ],
        'line_total' => 3.23,
    ]);
});

it('prices a multiple option at zero when its price is missing or not numeric', function (array $option): void {
    $fieldtype = optionFieldtypeForConfig(['input_type' => 'checkbox', 'options' => [$option]]);

    $out = $fieldtype->process(['keys' => ['a']]);

    expect(data_get($out, 'selections.0.price'))->toBe(0.0)
        ->and(data_get($out, 'line_total'))->toBe(0.0);
})->with([
    'missing' => [['key' => 'a']],
    'not numeric' => [['key' => 'a', 'price' => 'abc']],
]);

it('keeps resolving multiple keys after an unknown one', function (): void {
    $fieldtype = optionFieldtypeForConfig(['input_type' => 'checkbox', 'options' => [['key' => 'a', 'price' => 25]]]);

    expect(data_get($fieldtype->process(['keys' => ['ghost', 'a']]), 'keys'))->toBe(['a']);
});

it('matches an integer multiple key against a string option key and reads a non-scalar one as empty', function (): void {
    $fieldtype = optionFieldtypeForConfig([
        'input_type' => 'checkbox',
        'options' => [
            ['key' => '5', 'price' => 5],
            ['key' => '', 'label' => 'Empty Key', 'price' => 1],
        ],
    ]);

    $out = $fieldtype->process(['keys' => [5, ['x']]]);

    expect(data_get($out, 'keys'))->toBe(['5', ''])
        ->and(data_get($out, 'selections.1.label'))->toBe('Empty Key');
});
