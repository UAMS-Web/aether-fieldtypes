<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Validator;
use Illuminate\Support\HtmlString;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Statamic\Facades\Form;
use Statamic\Fields\Field;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Replicator;
use UAMSWeb\Aether\Fieldtypes\Rules\ReplicatorMinSets;
use UAMSWeb\Aether\Fieldtypes\Rules\ReplicatorRequireAtLeastOneEnabledSet;

/**
 * Unit tests for the custom Replicator fieldtype (UAMSWeb\Aether\Fieldtypes\Fieldtypes\Replicator).
 *
 * Verifies min_sets config in Boundaries & Limits and validation that enforces
 * the minimum number of sets.
 *
 * Mutation: 100% on UAMSWeb\Aether\Fieldtypes\Fieldtypes\Replicator (17 mutants, --covered-only).
 *
 * @command  vendor/bin/pest tests/Integration/Fieldtypes/ReplicatorFieldtypeTest.php
 */
it('config includes min sets in boundaries and limits', function (): void {
    $fieldtype = new Replicator;

    // Invoke configFieldItems via reflection (protected method).
    $reflection = new ReflectionClass($fieldtype);
    $method = $reflection->getMethod('configFieldItems');
    $config = $method->invoke($fieldtype);
    $boundariesSection = array_find(is_array($config) ? $config : [], fn ($section): bool => is_array($section)
    && isset($section['display'])
    && $section['display'] === __('Boundaries & Limits'));

    expect($boundariesSection)->not->toBeNull('Boundaries & Limits section should exist');
    $boundariesFields = data_get($boundariesSection, 'fields');
    // toHaveKey()'s second argument is an expected value, not a message, so pass
    // only the key.
    expect($boundariesFields)->toHaveKey('min_sets');
    expect(data_get($boundariesSection, 'fields.min_sets.type'))->toBe('integer');
    expect($boundariesFields)->toHaveKey('max_sets');
});

it('rules fail when fewer sets than min sets', function (): void {
    // Build a replicator field with min_sets set to 2 and required.
    $field = new Field(
        'blocks',
        [
            'type' => 'replicator',
            'validate' => ['required'],
            'min_sets' => 2,
            'sets' => [
                'main' => [
                    'sets' => [
                        'text' => [
                            'display' => 'Text',
                            'fields' => [],
                        ],
                    ],
                ],
            ],
        ]
    );

    /** @var Replicator $fieldtype */
    $fieldtype = (new Replicator)->setField($field);
    $rules = $fieldtype->rules();

    expect($rules)->not->toBeEmpty('rules should not be empty');

    // Validate a value with only one set (below min_sets of 2).
    $validator = Validator::make(
        ['blocks' => [['type' => 'text', '_id' => '1', 'enabled' => true]]],
        ['blocks' => $rules]
    );

    expect($validator->fails())->toBeTrue('Validation should fail when fewer sets than min_sets');
    expect($validator->errors()->first('blocks'))->toContain('2');
});

it('rules pass when at least min sets', function (): void {
    // Build a replicator field with min_sets set to 2 and required.
    $field = new Field(
        'blocks',
        [
            'type' => 'replicator',
            'validate' => ['required'],
            'min_sets' => 2,
            'sets' => [
                'main' => [
                    'sets' => [
                        'text' => [
                            'display' => 'Text',
                            'fields' => [],
                        ],
                    ],
                ],
            ],
        ]
    );

    /** @var Replicator $fieldtype */
    $fieldtype = (new Replicator)->setField($field);
    $rules = $fieldtype->rules();

    // Validate a value with two sets (meets min_sets of 2).
    $validator = Validator::make(
        [
            'blocks' => [
                ['type' => 'text', '_id' => '1', 'enabled' => true],
                ['type' => 'text', '_id' => '2', 'enabled' => true],
            ],
        ],
        ['blocks' => $rules]
    );

    expect($validator->fails())->toBeFalse('Validation should pass when at least min_sets sets present');
});

it('rules do not include min sets when not configured', function (): void {
    // Build a replicator field without min_sets.
    $field = new Field(
        'blocks',
        [
            'type' => 'replicator',
            'sets' => [
                'main' => [
                    'sets' => [
                        'text' => [
                            'display' => 'Text',
                            'fields' => [],
                        ],
                    ],
                ],
            ],
        ]
    );

    /** @var Replicator $fieldtype */
    $fieldtype = (new Replicator)->setField($field);
    $rules = $fieldtype->rules();

    // Validate an empty value; no min_sets rule should apply.
    $validator = Validator::make(
        ['blocks' => []],
        ['blocks' => $rules]
    );

    expect($validator->fails())->toBeFalse('Validation with empty value should not fail on min_sets when unset');
});

it('does not enforce min sets when field not required', function (): void {
    // Build a replicator field with min_sets but no required rule.
    $field = new Field(
        'blocks',
        [
            'type' => 'replicator',
            'min_sets' => 2,
            'sets' => [
                'main' => [
                    'sets' => [
                        'text' => [
                            'display' => 'Text',
                            'fields' => [],
                        ],
                    ],
                ],
            ],
        ]
    );

    /** @var Replicator $fieldtype */
    $fieldtype = (new Replicator)->setField($field);
    $rules = $fieldtype->rules();

    // Validate with only one set; field is not required so min_sets should not apply.
    $validator = Validator::make(
        ['blocks' => [['type' => 'text', '_id' => '1', 'enabled' => true]]],
        ['blocks' => $rules]
    );

    expect($validator->fails())->toBeFalse('Validation should pass when field is not required even with fewer than min_sets');
});

/**
 * Build a configured Replicator fieldtype (one `contact` set type) with the given bound value.
 *
 * @param  array<int, array<string, mixed>>  $value
 * @param  string|null  $formHandle  Handle of the form the field belongs to, or null for a field with no form.
 */
function replicatorFieldtypeWithValue(array $value, ?string $formHandle = null): Replicator
{
    $config = [
        'type' => 'replicator',
        'sets' => [
            'main' => [
                'sets' => [
                    'contact' => ['display' => 'Contact', 'fields' => [
                        ['handle' => 'name', 'field' => ['type' => 'text', 'display' => 'Name']],
                    ]],
                ],
            ],
        ],
    ];

    $field = new Field('referrals', $config);
    $field->setValue($value);

    if ($formHandle !== null) {
        $field->setForm(Form::make($formHandle));
    }

    /** @var Replicator $fieldtype */
    $fieldtype = (new Replicator)->setField($field);

    return $fieldtype;
}

/**
 * Render the field's renderable data with a minimal child-render callback.
 *
 * @return array<string, mixed>
 */
function replicatorRenderable(Replicator $fieldtype): array
{
    return $fieldtype->preProcessTagRenderable([], fn (Field $child): array => ['name' => $child->handle()]);
}

it('coerces each row enabled flag to a boolean when rebuilding rows (#675)', function (mixed $enabled, bool $expected): void {
    $data = replicatorRenderable(replicatorFieldtypeWithValue([
        ['type' => 'contact', 'enabled' => $enabled, 'name' => 'Ada'],
    ]));

    /** @var array<int, array<string, mixed>> $rows */
    $rows = $data['replicator_rows'];
    expect($rows[0]['enabled'])->toBe($expected);
})->with([
    'string 0 (disabled) stays disabled' => ['0', false],
    'string 1 (enabled)' => ['1', true],
    'boolean false' => [false, false],
    'boolean true' => [true, true],
    'string false' => ['false', false],
    'string no' => ['no', false],
    'string off in capitals with spaces' => [' OFF ', false],
    'string off' => ['off', false],
    'an empty string' => ['', false],
    'string 00, which is not an off value' => ['00', true],
    'string yes' => ['yes', true],
    'integer 0' => [0, false],
    'integer 1' => [1, true],
]);

it('defaults a row with no enabled key to enabled', function (): void {
    $data = replicatorRenderable(replicatorFieldtypeWithValue([
        ['type' => 'contact', 'name' => 'Ada'],
    ]));

    /** @var array<int, array<string, mixed>> $rows */
    $rows = $data['replicator_rows'];
    expect($rows[0]['enabled'])->toBeTrue();
});

it('renders each configured set type as a template and drops unknown-type rows', function (): void {
    $data = replicatorRenderable(replicatorFieldtypeWithValue([
        ['type' => 'contact', 'enabled' => '1', 'name' => 'Ada'],
        ['type' => 'not_a_real_set', 'enabled' => '1'],
    ]));

    // The unknown-type row is skipped; the valid one survives at index 0.
    expect($data['replicator_rows'])->toHaveCount(1);
    /** @var array<int, array<string, mixed>> $rows */
    $rows = $data['replicator_rows'];
    expect($rows[0]['type'])->toBe('contact');

    // A row carries its set type's label, which names the row's controls
    expect($rows[0]['display'])->toBe('Contact');

    // One template per configured set type, keyed on the placeholder index.
    expect($data['replicator_set_templates'])->toHaveCount(1);
    /** @var array<int, array<string, mixed>> $templates */
    $templates = $data['replicator_set_templates'];
    expect($templates[0]['type'])->toBe('contact');
    expect($data['replicator_index_token'])->toBe(Replicator::INDEX_TOKEN);
});

it('labels a row and a template from the set handle when the set has no label', function (): void {
    $field = new Field('people', [
        'type' => 'replicator',
        'sets' => ['main' => ['sets' => ['next_of_kin' => ['fields' => [
            ['handle' => 'name', 'field' => ['type' => 'text']],
        ]]]]],
    ]);
    $field->setValue([['type' => 'next_of_kin', 'enabled' => '1']]);

    /** @var Replicator $fieldtype */
    $fieldtype = (new Replicator)->setField($field);
    $data = replicatorRenderable($fieldtype);

    /** @var array<int, array<string, mixed>> $rows */
    $rows = $data['replicator_rows'];
    /** @var array<int, array<string, mixed>> $templates */
    $templates = $data['replicator_set_templates'];
    expect($rows[0]['display'])->toBe('NextOfKin')
        ->and($templates[0]['display'])->toBe('NextOfKin');
});

it('tells a field with an input of its own id from a group, by its markup', function (?string $markup, bool $expected): void {
    $data = replicatorFieldtypeWithValue([['type' => 'contact', 'enabled' => '1']])
        ->preProcessTagRenderable([], fn (Field $child): array => [
            'id' => 'form-name',
            ...($markup === null ? [] : ['field' => new HtmlString($markup)]),
        ]);

    // The row's field and the blank template's field are told apart alike
    foreach (['replicator_rows', 'replicator_set_templates'] as $key) {
        /** @var array<int, array{fields: array<int, array<string, mixed>>}> $sets */
        $sets = $data[$key];
        expect($sets[0]['fields'][0]['is_group'])->toBe($expected);
    }
})->with([
    'an input' => ['<div><input type="text" id="form-name"></div>', false],
    'an input with no type' => ['<input id="form-name">', false],
    'a select list' => ['<select id="form-name"></select>', false],
    'a text area' => ['<textarea id="form-name"></textarea>', false],
    'radios with longer ids' => ['<input type="radio" id="form-name-a"><input type="radio" id="form-name-b">', true],
    'a hidden input' => ['<input type="hidden" id="form-name"><canvas></canvas>', true],
    'another element' => ['<div id="form-name"><input id="form-name-first"></div>', true],
    'an input Alpine creates' => ['<template x-for="a in b"><input id="form-name"></template>', true],
    'no markup' => [null, false],
]);

it('seeds a multi-valued choice subfield as an empty list in each set scope (#2687)', function (): void {
    $field = new Field('people', [
        'type' => 'replicator',
        'sets' => ['main' => ['sets' => ['person' => ['display' => 'Person', 'fields' => [
            ['handle' => 'name', 'field' => ['type' => 'text']],
            ['handle' => 'pets', 'field' => ['type' => 'checkboxes', 'options' => ['cat' => 'Cat']]],
            ['handle' => 'tags', 'field' => ['type' => 'select', 'multiple' => true, 'options' => ['a' => 'A']]],
            ['handle' => 'size', 'field' => ['type' => 'select', 'options' => ['s' => 'S']]],
        ]]]]],
    ]);
    $field->setValue([['type' => 'person', 'enabled' => '1', 'pets' => ['cat']]]);

    /** @var Replicator $fieldtype */
    $fieldtype = (new Replicator)->setField($field);
    $data = replicatorRenderable($fieldtype);

    /** @var array<int, array{set_values: string}> $templates */
    $templates = $data['replicator_set_templates'];
    /** @var array<int, array{set_values: string}> $rows */
    $rows = $data['replicator_rows'];

    // `x-model` treats a checkbox bound to a non-array as one boolean, so a null seed would make
    // one click check every box. A single select and a text field keep their null.
    expect(json_decode(html_entity_decode($templates[0]['set_values']), true))
        ->toBe(['name' => null, 'pets' => [], 'tags' => [], 'size' => null]);

    // A value the row already carries is kept, and only an absent one takes the empty list.
    expect(json_decode(html_entity_decode($rows[0]['set_values']), true))
        ->toBe(['name' => null, 'pets' => ['cat'], 'tags' => [], 'size' => null]);
});

/**
 * Put a failed submission in the session: old input for `referrals`, and errors in one form's bag.
 *
 * @param  array<int, array<string, mixed>>  $rows
 */
function flashFailedReplicatorSubmission(array $rows, string $failedFormHandle): void
{
    request()->setLaravelSession(app('session.store'));
    session()->put('_old_input', ['referrals' => $rows]);
    session()->put('errors', (new ViewErrorBag)->put(
        'form.'.$failedFormHandle,
        new MessageBag(['referrals' => ['The referrals field is invalid.']]),
    ));
}

it('renders the old input rows, disabled sets included, for the form whose error bag has errors (#224)', function (): void {
    flashFailedReplicatorSubmission([
        ['type' => 'contact', 'enabled' => '0', 'name' => 'Submitted'],
    ], 'contact');

    $data = replicatorRenderable(replicatorFieldtypeWithValue([
        ['type' => 'contact', 'enabled' => true, 'name' => 'Bound'],
    ], 'contact'));

    /** @var array<int, array<string, mixed>> $rows */
    $rows = $data['replicator_rows'];
    expect($rows)->toHaveCount(1)
        ->and($rows[0]['enabled'])->toBeFalse()
        ->and($rows[0]['set_values'])->toContain('Submitted')
        ->and($rows[0]['set_values'])->not->toContain('Bound');
});

it('renders the bound rows, not the failed form old input, when only a different form failed (#224)', function (): void {
    flashFailedReplicatorSubmission([
        ['type' => 'contact', 'enabled' => '0', 'name' => 'Submitted'],
    ], 'contact');

    $data = replicatorRenderable(replicatorFieldtypeWithValue([
        ['type' => 'contact', 'enabled' => true, 'name' => 'Bound'],
    ], 'newsletter'));

    /** @var array<int, array<string, mixed>> $rows */
    $rows = $data['replicator_rows'];
    expect($rows)->toHaveCount(1)
        ->and($rows[0]['enabled'])->toBeTrue()
        ->and($rows[0]['set_values'])->toContain('Bound')
        ->and($rows[0]['set_values'])->not->toContain('Submitted');
});

it('renders the bound rows for a form when the session holds old input and no errors (#224)', function (): void {
    request()->setLaravelSession(app('session.store'));
    session()->put('_old_input', ['referrals' => [['type' => 'contact', 'enabled' => '0', 'name' => 'Submitted']]]);

    $data = replicatorRenderable(replicatorFieldtypeWithValue([
        ['type' => 'contact', 'enabled' => true, 'name' => 'Bound'],
    ], 'contact'));

    /** @var array<int, array<string, mixed>> $rows */
    $rows = $data['replicator_rows'];
    expect($rows[0]['set_values'])->toContain('Bound')
        ->and($rows[0]['set_values'])->not->toContain('Submitted');
});

it('keeps reading old input for a replicator rendered with no form (#224)', function (): void {
    flashFailedReplicatorSubmission([
        ['type' => 'contact', 'enabled' => '0', 'name' => 'Submitted'],
    ], 'contact');

    $data = replicatorRenderable(replicatorFieldtypeWithValue([
        ['type' => 'contact', 'enabled' => true, 'name' => 'Bound'],
    ]));

    /** @var array<int, array<string, mixed>> $rows */
    $rows = $data['replicator_rows'];
    expect($rows[0]['enabled'])->toBeFalse()
        ->and($rows[0]['set_values'])->toContain('Submitted');
});

/**
 * Build a Replicator fieldtype over the given field config, merged into a one-set replicator.
 *
 * @param  array<string, mixed>  $config
 */
function replicatorFieldtypeWithConfig(array $config): Replicator
{
    $field = new Field('referrals', array_merge([
        'type' => 'replicator',
        'sets' => ['main' => ['sets' => ['contact' => ['display' => 'Contact', 'fields' => [
            ['handle' => 'name', 'field' => ['type' => 'text']],
        ]]]]],
    ], $config));

    /** @var Replicator $fieldtype */
    $fieldtype = (new Replicator)->setField($field);

    return $fieldtype;
}

it('declares the minimum sets setting whole', function (): void {
    $method = new ReflectionMethod(Replicator::class, 'configFieldItems');
    /** @var array<int, array<string, mixed>> $config */
    $config = $method->invoke(new Replicator);
    $section = array_find($config, fn (array $section): bool => ($section['display'] ?? null) === __('Boundaries & Limits'));

    expect(data_get($section, 'fields.min_sets'))->toBe([
        'display' => __('Minimum Sets'),
        'instructions' => __('aether-fieldtypes::validation.replicator.min_sets_instructions'),
        'type' => 'integer',
    ]);
});

it('adds the set rules a required field and its minimum ask for', function (array $config, array $expected): void {
    /** @var array<string, mixed> $typedConfig */
    $typedConfig = $config;

    $rules = replicatorFieldtypeWithConfig($typedConfig)->rules();
    $added = array_values(array_map(fn (object $rule): string => $rule::class, array_filter($rules, is_object(...))));

    expect($added)->toBe($expected);
})->with([
    'nothing' => [[], []],
    'required' => [['validate' => ['required']], [ReplicatorRequireAtLeastOneEnabledSet::class]],
    'a minimum of 2' => [['min_sets' => 2], [ReplicatorMinSets::class]],
    'required with a minimum of 2' => [['validate' => ['required'], 'min_sets' => 2], [ReplicatorRequireAtLeastOneEnabledSet::class, ReplicatorMinSets::class]],
    'a minimum of 1' => [['min_sets' => 1], [ReplicatorMinSets::class]],
    'a minimum of 0' => [['min_sets' => 0], []],
    'a minimum that is not a number' => [['min_sets' => 'abc'], []],
    'a minimum that is not scalar' => [['min_sets' => [5]], []],
]);

it('stores each row enabled flag as a boolean, leaving a row without one alone', function (string $method): void {
    /** @var array<int, array<string, mixed>> $rows */
    $rows = replicatorFieldtypeWithConfig([])->{$method}([
        ['type' => 'contact', 'enabled' => '0', 'name' => 'Ada'],
        ['type' => 'contact', 'enabled' => '1', 'name' => 'Bo'],
        ['type' => 'contact', 'name' => 'Cy'],
    ]);

    expect($rows[0]['enabled'])->toBeFalse()
        ->and($rows[1]['enabled'])->toBeTrue()
        ->and($rows[2])->not->toHaveKey('enabled');
})->with(['process', 'preProcessValidatable']);

it('renders the rows and set templates whole, with each subfield in the form', function (): void {
    $data = replicatorFieldtypeWithValue([
        ['type' => 'contact', 'enabled' => '1', 'name' => 'Ada/é'],
    ], 'contact')->preProcessTagRenderable(['kept' => true], fn (Field $child): array => [
        'name' => $child->handle(),
        'form' => $child->form()?->handle(),
    ]);

    expect($data)->toBe([
        'kept' => true,
        'replicator_rows' => [[
            'type' => 'contact',
            'display' => 'Contact',
            'enabled' => true,
            'index' => 0,
            'fields' => [['name' => 'referrals[0][name]', 'form' => 'contact', 'is_group' => false]],
            'set_values' => '{&quot;name&quot;:&quot;Ada/é&quot;}',
        ]],
        'replicator_set_templates' => [[
            'type' => 'contact',
            'display' => 'Contact',
            'fields' => [['name' => 'referrals[REPLICATORSETINDEX][name]', 'form' => 'contact', 'is_group' => false]],
            'set_values' => '{&quot;name&quot;:null}',
        ]],
        'replicator_min_sets' => 0,
        'replicator_index_token' => Replicator::INDEX_TOKEN,
    ]);
});

it('leaves the data alone for a field with no handle', function (): void {
    /** @var Replicator $fieldtype */
    $fieldtype = (new Replicator)->setField(new Field(null, ['type' => 'replicator']));

    expect($fieldtype->preProcessTagRenderable(['kept' => true], fn (Field $child): array => []))->toBe(['kept' => true]);
});

it('names each set template from its display, or from its handle', function (): void {
    $data = replicatorRenderable(replicatorFieldtypeWithConfig(['sets' => ['main' => ['sets' => [
        'contact_card' => ['fields' => []],
        '42' => ['fields' => []],
        'seven' => ['display' => 7, 'fields' => []],
    ]]]]));

    /** @var array<int, array<string, mixed>> $templates */
    $templates = $data['replicator_set_templates'];

    // Core's flattenedSetsConfig() flattens the groups with flatMap(), which renumbers a numeric
    // set handle from 0; the template still reads it as a string.
    expect(array_map(fn (array $template): array => [$template['type'], $template['display']], $templates))
        ->toBe([['contact_card', 'ContactCard'], ['0', '0'], ['seven', '7']]);
});

it('passes the minimum sets to the template as a non-negative integer', function (mixed $minSets, int $expected): void {
    expect(replicatorRenderable(replicatorFieldtypeWithConfig(['min_sets' => $minSets]))['replicator_min_sets'])->toBe($expected);
})->with([
    'a numeric string' => ['3', 3],
    'a negative number' => [-2, 0],
    'zero' => [0, 0],
    'not a number' => ['abc', 0],
    'unset' => [null, 0],
]);

it('gives each nesting depth its own index token', function (string $handle, string $token): void {
    expect(Replicator::indexTokenFor($handle))->toBe($token);
})->with([
    'top level' => ['blocks', Replicator::INDEX_TOKEN],
    'one bracket' => ['blocks[0]', Replicator::INDEX_TOKEN],
    'one level down' => ['blocks[0][items]', 'REPLICATOR-NESTED-1-INDEX'],
    'two levels down' => ['blocks[0][items][1][rows]', 'REPLICATOR-NESTED-2-INDEX'],
]);

it('seeds no value for a subfield with an empty handle', function (): void {
    $data = replicatorRenderable(replicatorFieldtypeWithConfig(['sets' => ['main' => ['sets' => ['contact' => ['fields' => [
        ['handle' => '', 'field' => ['type' => 'text']],
        ['handle' => 'name', 'field' => ['type' => 'text']],
    ]]]]]]));

    /** @var array<int, array{set_values: string}> $templates */
    $templates = $data['replicator_set_templates'];

    expect($templates[0]['set_values'])->toBe('{&quot;name&quot;:null}');
});

it('renders a subfield with no handle under an empty bracket and seeds no value for it', function (): void {
    $data = replicatorRenderable(replicatorFieldtypeWithConfig(['sets' => ['main' => ['sets' => ['contact' => ['fields' => [
        ['handle' => null, 'field' => ['type' => 'text']],
        ['handle' => 'name', 'field' => ['type' => 'text']],
    ]]]]]]));

    /** @var array<int, array{fields: array<int, array{name: string}>, set_values: string}> $templates */
    $templates = $data['replicator_set_templates'];

    expect(array_column($templates[0]['fields'], 'name'))->toBe([
        'referrals['.Replicator::INDEX_TOKEN.'][]',
        'referrals['.Replicator::INDEX_TOKEN.'][name]',
    ])
        ->and($templates[0]['set_values'])->toBe('{&quot;name&quot;:null}');
});
