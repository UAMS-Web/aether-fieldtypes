<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Validator;
use Statamic\Facades\Antlers;
use Statamic\Fields\Field;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Range;

/**
 * Tests for UAMSWeb\Aether\Fieldtypes\Fieldtypes\Range: its Control Panel identity, the config lists it hands the
 * Input trait, its stored value, its validation rules and its public form partial.
 *
 * @command  vendor/bin/pest tests/Integration/Fieldtypes/RangeFieldtypeTest.php
 */
covers(Range::class);

/**
 * Build a Range fieldtype bound to a Field with the given config.
 *
 * @param  array<mixed>  $config  Field config merged over the type handle
 */
function rangeFieldtype(array $config = []): Range
{
    // Build the fieldtype under test
    $fieldtype = new Range;

    // Bind a Field with the given config over the type handle
    $fieldtype->setField(new Field('range', array_merge(['type' => 'range'], $config)));

    return $fieldtype;
}

/**
 * Call a protected Range method via reflection.
 *
 * @param  string  $method  Protected method name to invoke
 * @return mixed Reflected method return value
 */
function rangeCall(string $method): mixed
{
    // Reflect the protected method and invoke it on a fresh fieldtype
    return new ReflectionMethod(Range::class, $method)->invoke(rangeFieldtype());
}

/**
 * Validate one value against a Range fieldtype's rules and return the error messages.
 *
 * @param  array<mixed>  $config  Field config (min, max and step)
 * @param  mixed  $value  Value under validation
 * @return array<string>
 */
function rangeErrors(array $config, mixed $value): array
{
    // Run the fieldtype's rules through Laravel's validator
    $validator = Validator::make(['range' => $value], ['range' => rangeFieldtype($config)->rules()]);

    return $validator->errors()->all();
}

it('identifies itself in the Control Panel and in forms', function (): void {
    $fieldtype = rangeFieldtype();

    expect($fieldtype::handle())->toBe('range')
        ->and($fieldtype->component())->toBe('range')
        ->and($fieldtype->selectable())->toBeTrue()
        ->and($fieldtype->selectableInForms())->toBeTrue()
        ->and(app('statamic.fieldtypes')->get('range'))->toBe(Range::class);
});

it('allows no autocomplete keys', function (): void {
    expect(rangeCall('getAllowedAutocompleteKeys'))->toBe([]);
});

it('pins every config field override exactly', function (): void {
    expect(rangeCall('getConfigFieldOverrides'))->toBe([
        'input_type' => ['default' => 'range'],
        'default' => ['type' => 'float'],
        'max' => ['type' => 'float', 'default' => 100],
        'min' => ['type' => 'float', 'default' => 0],
        'step' => ['type' => 'float', 'default' => 1],
    ]);
});

it('pins every hidden config field handle exactly', function (): void {
    expect(rangeCall('getHiddenConfigFields'))->toBe([
        'accept',
        'accesskey',
        'alt',
        'anchor',
        'autocapitalize',
        'autocapitalize_setting',
        'autocomplete',
        'autocomplete_query',
        'autocorrect',
        'calculation_decimals',
        'calculation_type',
        'capture',
        'checked',
        'class',
        'contenteditable',
        'debounce',
        'default',
        'dir',
        'dirname',
        'draggable',
        'enterkeyhint',
        'exportparts',
        'focus',
        'form',
        'formaction',
        'formenctype',
        'formmethod',
        'formnovalidate',
        'formtarget',
        'height',
        'id',
        'inert',
        'input_mask',
        'input_mask_append_text',
        'input_mask_append_text_enabled',
        'input_mask_autofix',
        'input_mask_blocks',
        'input_mask_class',
        'input_mask_compiledMasks',
        'input_mask_currentMask',
        'input_mask_definitions',
        'input_mask_displayChar',
        'input_mask_eager',
        'input_mask_enum',
        'input_mask_exposeMask',
        'input_mask_from',
        'input_mask_lazy',
        'input_mask_mapToRadix',
        'input_mask_mask',
        'input_mask_mask_MaskedDynamic',
        'input_mask_mask_MaskedFunction',
        'input_mask_mask_MaskedPattern',
        'input_mask_mask_MaskedRegExp',
        'input_mask_max',
        'input_mask_maxLength',
        'input_mask_min',
        'input_mask_normalizeZeros',
        'input_mask_overwrite',
        'input_mask_padFractionalZeros',
        'input_mask_parent',
        'input_mask_pattern',
        'input_mask_placeholderChar',
        'input_mask_prepare_case',
        'input_mask_prepend_text',
        'input_mask_prepend_text_enabled',
        'input_mask_radix',
        'input_mask_repeat',
        'input_mask_scale',
        'input_mask_skipInvalid',
        'input_mask_store_unmasked',
        'input_mask_thousandsSeparator',
        'input_mask_to',
        'input_type',
        'inputmode',
        'is',
        'itemid',
        'itemprop',
        'itemref',
        'itemscope',
        'itemtype',
        'lang',
        'list',
        'maxlength',
        'minlength',
        'multiple',
        'name',
        'nonce',
        'part',
        'pattern',
        'placeholder',
        'popover',
        'popovertarget',
        'popovertargetaction',
        'role',
        'size',
        'slot',
        'spellcheck',
        'src',
        'style',
        'tabindex',
        'title',
        'transform_case',
        'translate',
        'virtualkeyboardpolicy',
        'width',
        'writingsuggestions',
    ]);
});

it('offers min, max and step and hides the options a range input does not use', function (): void {
    $hidden = rangeCall('getHiddenConfigFields');

    expect($hidden)->toContain('minlength', 'maxlength', 'pattern', 'placeholder')
        ->not->toContain('min', 'max', 'step', 'default', 'prepend', 'append');
});

it('stores a number, as a whole number unless a bound or the step is decimal', function (mixed $data, array $config, int|float|string|null $expected): void {
    expect(rangeFieldtype($config)->process($data))->toBe($expected);
})->with([
    'whole string' => ['40', [], 40],
    'whole int' => [7, [], 7],
    'decimal step' => ['2.5', ['step' => 0.5], 2.5],
    'decimal step, whole value' => ['3', ['step' => 0.5], 3.0],
    'decimal min' => ['3', ['min' => 0.5], 3.0],
    'empty string' => ['', [], null],
    'null' => [null, [], null],
    'not a number is left to validation' => ['abc', [], 'abc'],
]);

it('accepts a value inside the bounds and on the step', function (mixed $value, array $config): void {
    expect(rangeErrors($config, $value))->toBe([]);
})->with([
    'default bounds' => [50, []],
    'at min' => [0, []],
    'at max' => [100, []],
    'on a step from min' => [15, ['min' => 5, 'max' => 50, 'step' => 5]],
    'decimal step' => [0.3, ['min' => 0, 'max' => 1, 'step' => 0.1]],
    'string number' => ['20', []],
    'step counted from a min the step does not divide' => [7, ['min' => 2, 'max' => 50, 'step' => 5]],
    'step float noise above a whole step' => [2.1, ['min' => 0, 'max' => 5, 'step' => 0.7]],
    'step float noise below a whole step' => [0.7, ['min' => 0, 'max' => 5, 'step' => 0.1]],
    'blank min counts steps from zero' => [15, ['min' => '', 'max' => 50, 'step' => 5]],
]);

it('refuses a value outside min and max', function (mixed $value, array $config): void {
    expect(rangeErrors($config, $value))->not->toBe([]);
})->with([
    'below min' => [-1, []],
    'above max' => [101, []],
    'below configured min' => [4, ['min' => 5, 'max' => 50]],
    'above configured max' => [51, ['min' => 5, 'max' => 50]],
]);

it('refuses a value off the step, counted from min', function (): void {
    // 12 is in range but not a whole number of 5-steps above 5
    expect(rangeErrors(['min' => 5, 'max' => 50, 'step' => 5], 12))
        ->toBe(['The value must be a multiple of 5 counted from the minimum.']);
});

it('refuses a value off the step when min is blank or the step is the default', function (array $config, mixed $value): void {
    expect(rangeErrors($config, $value))->not->toBe([]);
})->with([
    'blank min, off a multiple of 5' => [['min' => '', 'step' => 5], 14],
    'blank min, one above zero' => [['min' => '', 'step' => 5], 1],
    'default step of 1 refuses a fraction' => [[], 2.5],
]);

it('refuses a value that is not a number', function (): void {
    expect(rangeErrors([], 'abc'))->not->toBe([]);
});

it('skips the step rule when the step is not a positive number', function (mixed $step): void {
    expect(rangeErrors(['step' => $step], 33))->toBe([]);
})->with(['zero' => [0], 'negative' => [-1], 'text' => ['abc']]);

it('renders an input of type range with min, max and step in the form partial', function (): void {
    // Render a field the way Statamic's form renderer hands it to the partial
    $html = (string) Antlers::parse(
        file_get_contents(__DIR__.'/../../../resources/views/forms/fields/range.antlers.html') ?: '',
        [
            'handle' => 'satisfaction',
            'id' => 'form-satisfaction',
            'type' => 'range',
            'input_type' => 'text',
            'min' => 0,
            'max' => 10,
            'step' => 2,
            'visibility' => 'visible',
            'validate' => [],
            'value' => '4',
        ],
        true,
    );

    // Expect one range input carrying the handle, the value and the bounds
    expect($html)->toContain('type="range"')
        ->toContain('name="satisfaction"')
        ->toContain('value="4"')
        ->toContain('min="0"')
        ->toContain('max="10"')
        ->toContain('step="2"');
});
