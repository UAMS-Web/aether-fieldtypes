<?php

declare(strict_types=1);

use Statamic\Facades\Antlers;
use Statamic\Fields\Fieldtype;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Checkboxes;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\CssSelector;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Currency;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Email;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Floatval;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Hidden;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Identifier;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Integer;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Month;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Password;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Phone;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Radio;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Range;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Select;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Text;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Time;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Url;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Username;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Week;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Xpath;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\ZipCode;
use UAMSWeb\Aether\Fieldtypes\Ownership\Claim;
use UAMSWeb\Aether\Fieldtypes\Ownership\OwnerMap;

/**
 * The public form partials the input fieldtypes ship, and the handles the add-on serves.
 *
 * @command  vendor/bin/pest tests/Integration/FormFieldPartialsTest.php
 */
it('serves every input fieldtype under the handle it replaces', function (string $handle, Fieldtype $fieldtype): void {
    // Expect the host's fieldtype registry to resolve the handle to the add-on class, without a stand-in
    expect($fieldtype::handle())->toBe($handle)
        ->and(app('statamic.fieldtypes')->get($handle))->toBe($fieldtype::class);
})->with([
    'css_selector' => ['css_selector', new CssSelector],
    'currency' => ['currency', new Currency],
    'email' => ['email', new Email],
    'float' => ['float', new Floatval],
    'hidden' => ['hidden', new Hidden],
    'identifier' => ['identifier', new Identifier],
    'integer' => ['integer', new Integer],
    'month' => ['month', new Month],
    'password' => ['password', new Password],
    'phone' => ['phone', new Phone],
    'range' => ['range', new Range],
    'text' => ['text', new Text],
    'time' => ['time', new Time],
    'url' => ['url', new Url],
    'username' => ['username', new Username],
    'week' => ['week', new Week],
    'xpath' => ['xpath', new Xpath],
    'zip_code' => ['zip_code', new ZipCode],
]);

it('offers a public form partial for each handle that has one, and the default the rest render through', function (string $name): void {
    // Expect Statamic's own view namespace to find the add-on's partial
    expect(view()->exists('statamic::forms.fields.'.$name))->toBeTrue();
})->with(['default', 'email', 'float', 'hidden', 'integer', 'password', 'phone', 'range', 'text', 'time', 'url', 'username']);

it('resolves a fieldtype without a partial of its own to the default partial', function (): void {
    // Expect the default partial for a handle the add-on has no partial for, and the handle's partial where it has one
    expect((new Xpath)->view())->toBe('statamic::forms.fields.default')
        ->and((new Email)->view())->toBe('statamic::forms.fields.email');
});

it('renders the email partial through the default partial the add-on ships', function (): void {
    // Render a field the way Statamic's form renderer hands it to the partial
    $html = (string) Antlers::parse(
        file_get_contents(__DIR__.'/../../resources/views/forms/fields/email.antlers.html') ?: '',
        [
            'handle' => 'contact_email',
            'id' => 'form-contact_email',
            'type' => 'email',
            'input_type' => 'email',
            'visibility' => 'visible',
            'validate' => [],
            'value' => 'a@example.org',
        ],
        true,
    );

    // Expect one email input carrying the handle, the id and the value
    expect($html)->toContain('type="email"')
        ->toContain('name="contact_email"')
        ->toContain('id="form-contact_email"')
        ->toContain('value="a@example.org"');
});

it('renders a hidden input with no label markup, and honors the value', function (): void {
    // Render the hidden partial
    $html = (string) Antlers::parse(
        file_get_contents(__DIR__.'/../../resources/views/forms/fields/hidden.antlers.html') ?: '',
        ['handle' => 'token', 'id' => 'form-token', 'type' => 'hidden', 'value' => 'abc'],
        true,
    );

    // Expect a hidden input and nothing else
    expect($html)->toContain('type="hidden"')
        ->toContain('name="token"')
        ->toContain('value="abc"')
        ->not->toContain('form-control');
});

/**
 * Render a public form partial the way Statamic's form renderer hands it a field.
 *
 * @param  string  $partial  The partial's file name, without `.antlers.html`
 * @param  array<mixed>  $config  The field config the partial receives
 */
function renderFormPartial(string $partial, array $config): string
{
    return (string) Antlers::parse(
        file_get_contents(__DIR__.'/../../resources/views/forms/fields/'.$partial.'.antlers.html') ?: '',
        ['handle' => 'code', 'id' => 'form-code', 'type' => 'text', 'visibility' => 'visible', 'validate' => [], 'value' => 'abc'] + $config,
        true,
    );
}

it('renders no attribute for a config that is unset or "Not Specified"', function (string $partial, string $key, string $attribute, array $config): void {
    // Render with the config left at its default, which the Control Panel stores as the string `null`
    $html = renderFormPartial($partial, $config);

    // Expect the input and none of the attribute, so the browser never sees the literal `null`
    expect($html)->toContain('name="code"')
        ->not->toContain($attribute.'=')
        ->not->toContain('"null"');
})->with(function (): Generator {
    $attributes = [
        'default' => ['autocomplete' => 'autocomplete', 'spellcheck' => 'spellcheck', 'transform_case' => 'data-transform-case'],
        'integer' => ['autocomplete' => 'autocomplete'],
        'text' => ['autocomplete' => 'autocomplete'],
    ];

    foreach ($attributes as $partial => $keys) {
        foreach ($keys as $key => $attribute) {
            yield $partial.' '.$key.' unset' => [$partial, $key, $attribute, []];
            yield $partial.' '.$key.' Not Specified' => [$partial, $key, $attribute, [$key => 'null']];
        }
    }
});

it('renders the attribute when the config carries a real value', function (string $partial, string $key, string $attribute, string $value): void {
    // Render with a value the blueprint set
    $html = renderFormPartial($partial, [$key => $value]);

    // Expect the attribute with that value
    expect($html)->toContain($attribute.'="'.$value.'"');
})->with([
    'default autocomplete' => ['default', 'autocomplete', 'autocomplete', 'email'],
    'default spellcheck' => ['default', 'spellcheck', 'spellcheck', 'false'],
    'default transform_case' => ['default', 'transform_case', 'data-transform-case', 'uppercase'],
    'integer autocomplete' => ['integer', 'autocomplete', 'autocomplete', 'off'],
    'text autocomplete' => ['text', 'autocomplete', 'autocomplete', 'username'],
]);

it('registers a Control Panel component for every input fieldtype that has one of its own', function (): void {
    // Read this add-on's claims through the add-ons the test application booted
    $own = array_map(
        fn (Claim $claim): string => $claim->kind.'|'.$claim->name,
        array_filter(
            OwnerMap::fromInstalledAddons()->claims(),
            fn (Claim $claim): bool => $claim->owner === 'uams-web/aether-fieldtypes',
        ),
    );

    // Hidden and Time render through Statamic's own components, so they register none
    $fieldtypes = [new CssSelector, new Currency, new Email, new Floatval, new Identifier, new Integer, new Month, new Password, new Phone, new Text, new Url, new Username, new Week, new Xpath, new ZipCode];
    $expected = array_map(fn (Fieldtype $fieldtype): string => Claim::COMPONENT.'|'.$fieldtype->component().'-fieldtype', $fieldtypes);

    // Expect each component name claimed by the add-on, which the owner test then holds to one owner
    expect($own)->toContain(...$expected)
        ->and(array_map(fn (Fieldtype $fieldtype): string => $fieldtype->component(), [new Hidden, new Time]))->toBe(['hidden', 'time'])
        ->and($own)->not->toContain(Claim::COMPONENT.'|hidden-fieldtype', Claim::COMPONENT.'|time-fieldtype');
});

it('serves the choice fieldtypes under the handles they replace', function (string $handle, Fieldtype $fieldtype): void {
    // Expect the host's fieldtype registry to resolve each handle to the add-on class
    expect($fieldtype::handle())->toBe($handle)
        ->and(app('statamic.fieldtypes')->get($handle))->toBe($fieldtype::class);
})->with([
    'checkboxes' => ['checkboxes', new Checkboxes],
    'radio' => ['radio', new Radio],
    'select' => ['select', new Select],
]);

it('offers a public form partial for each choice fieldtype', function (string $name): void {
    // Expect Statamic's own view namespace to find the add-on's partial
    expect(view()->exists('statamic::forms.fields.'.$name))->toBeTrue();
})->with(['checkboxes', 'radio', 'select']);

it('claims the Control Panel components of Checkboxes and Radio, and none for Select', function (): void {
    // Read this add-on's claims through the add-ons the test application booted
    $own = array_map(
        fn (Claim $claim): string => $claim->kind.'|'.$claim->name,
        array_filter(
            OwnerMap::fromInstalledAddons()->claims(),
            fn (Claim $claim): bool => $claim->owner === 'uams-web/aether-fieldtypes',
        ),
    );

    // Select renders through Statamic's own component, so it registers none
    expect($own)->toContain(Claim::COMPONENT.'|custom_checkboxes-fieldtype', Claim::COMPONENT.'|custom_radio-fieldtype')
        ->and($own)->not->toContain(Claim::COMPONENT.'|select-fieldtype', Claim::COMPONENT.'|custom_select-fieldtype');
});

it('renders the Text partial with the length, input hint and capitalization options the editor set', function (): void {
    // Render a Text field carrying each option, with the input hint left unspecified
    $html = renderTextPartial(['maxlength' => 5, 'minlength' => 2, 'autocapitalize' => 'words', 'autocorrect' => 'off', 'inputmode' => 'numeric']);

    // Expect each option as an attribute on the input
    expect($html)->toContain('maxlength="5"')
        ->toContain('minlength="2"')
        ->toContain('autocapitalize="words"')
        ->toContain('autocorrect="off"')
        ->toContain('inputmode="numeric"');
});

it('renders one maxlength on the Text partial, taking character_limit over maxlength', function (): void {
    // Render a Text field with both options set
    $html = renderTextPartial(['maxlength' => 5, 'character_limit' => 7]);

    // Expect the character limit to win and the attribute to appear once
    expect($html)->toContain('maxlength="7"')
        ->not->toContain('maxlength="5"')
        ->and(substr_count($html, 'maxlength='))->toBe(1);
});

it('leaves the Text partial attributes off when the options are unset or Not Specified', function (): void {
    // Render a Text field whose options are the Not Specified string and null
    $html = renderTextPartial(['autocapitalize' => 'null', 'autocorrect' => 'null', 'inputmode' => 'null', 'minlength' => null]);

    // Expect no attribute for any of them
    expect($html)->not->toContain('autocapitalize=')
        ->not->toContain('autocorrect=')
        ->not->toContain('inputmode=')
        ->not->toContain('minlength=')
        ->not->toContain('maxlength=');
});

/**
 * Render the Text partial the way Statamic's form renderer hands it a field.
 *
 * @param  array<string, mixed>  $extra  Field config merged over the base field
 */
function renderTextPartial(array $extra): string
{
    return (string) Antlers::parse(
        file_get_contents(__DIR__.'/../../resources/views/forms/fields/text.antlers.html') ?: '',
        array_merge([
            'handle' => 'nickname',
            'id' => 'form-nickname',
            'type' => 'text',
            'input_type' => 'text',
            'visibility' => 'visible',
            'validate' => [],
            'value' => '',
        ], $extra),
        true,
    );
}

/**
 * Render a public form partial for a "Mom's medicines" field.
 *
 * @param  string  $partial  The partial's file name, without `.antlers.html`
 * @param  array<string, mixed>  $extra  Field config merged over the base field
 */
function renderMedicinesPartial(string $partial, array $extra): string
{
    return (string) Antlers::parse(
        file_get_contents(__DIR__.'/../../resources/views/forms/fields/'.$partial.'.antlers.html') ?: '',
        array_merge([
            'handle' => 'pills',
            'id' => 'form-pills',
            'display' => "Mom's medicines",
            'visibility' => 'visible',
            'validate' => [],
            'value' => null,
        ], $extra),
        true,
    );
}

/**
 * The opening tags in some markup that hold a given text.
 *
 * @return list<string>
 */
function tagsHolding(string $html, string $needle): array
{
    // A quoted attribute value may hold a `>`, so the values are matched whole
    preg_match_all('/<[a-z](?:"[^"]*"|\'[^\']*\'|[^\'">])*>/', $html, $matches);

    return array_values(array_filter($matches[0], fn (string $tag): bool => str_contains($tag, $needle)));
}

dataset('partials that turn red on an error', [
    'address' => ['address', [], 2],
    'date range' => ['date', ['mode' => 'range'], 2],
    'date' => ['date', [], 1],
    'integer' => ['integer', [], 1],
    'list' => ['list', [], 1],
    'name' => ['name', [], 2],
    'option' => ['option', ['input_type' => 'select'], 1],
    'partial_date' => ['partial_date', [], 3],
    'product' => ['product', ['selection_type' => 'multiple'], 1],
]);

it('links the error to every input that turns red', function (string $partial, array $config, int $inputs): void {
    // Render with an error and with instructions, which the error takes the place of
    /** @var array<string, mixed> $config */
    $html = renderMedicinesPartial($partial, [...$config, 'error' => 'Required.', 'instructions' => 'Help']);
    $red = tagsHolding($html, 'is-invalid');

    // Expect each red input, and nothing else, to name the error
    expect($red)->toHaveCount($inputs)
        ->and(substr_count($html, 'aria-describedby='))->toBe($inputs);

    foreach ($red as $tag) {
        expect($tag)->toContain('aria-invalid="true"')
            ->toContain('aria-describedby="form-pills-error"');
    }
})->with('partials that turn red on an error');

it('links the instructions, and no error, when there is none', function (string $partial, array $config, int $inputs): void {
    // Render with instructions alone, then with neither
    /** @var array<string, mixed> $config */
    $html = renderMedicinesPartial($partial, [...$config, 'instructions' => 'Help']);
    $bare = renderMedicinesPartial($partial, $config);

    // Expect the instructions on the same inputs, and no trace of an error
    expect(substr_count($html, 'aria-describedby="form-pills-instructions"'))->toBe($inputs)
        ->and($html)->not->toContain('aria-invalid')
        ->not->toContain('form-pills-error')
        ->and($bare)->not->toContain('aria-describedby')
        ->not->toContain('aria-invalid');
})->with('partials that turn red on an error');

it("gives the list rows what their names and the first one's id are built from", function (): void {
    // Render a list whose label holds a quote
    $html = renderMedicinesPartial('list', ['value' => ['a', 'b']]);
    $root = tagsHolding($html, 'x-data=');
    $row = tagsHolding($html, 'data-list-input');

    // Expect the label and the id on the root, and the row to read its own from the component
    expect($root)->toHaveCount(1)
        ->and($root[0])->toContain('data-list-id="form-pills"')
        ->toContain('data-list-label="Mom&#039;s medicines"')
        ->and($row)->toHaveCount(1)
        ->and($row[0])->toContain(':id="rowId(idx)"')
        ->toContain(':aria-label="rowName(idx)"')
        ->and(tagsHolding($html, 'data-list-add'))->toHaveCount(1);
});

it('links the error of an option field to each choice, and leaves naming the group to the form', function (string $mode): void {
    // Render two choices with an error
    $html = renderMedicinesPartial('option', [
        'input_type' => $mode,
        'option_choices' => [
            ['key' => 'a', 'label' => 'A', 'price' => 1, 'formatted_price' => '$1.00'],
            ['key' => 'b', 'label' => 'B', 'price' => 2, 'formatted_price' => '$2.00'],
        ],
        'error' => 'Required.',
    ]);
    $choices = tagsHolding($html, 'data-option-input');

    // Expect the link on both, and no group, which would be read a second time
    expect($choices)->toHaveCount(2)
        ->and($html)->not->toContain('role=');

    foreach ($choices as $tag) {
        expect($tag)->toContain('aria-invalid="true" aria-describedby="form-pills-error"');
    }
})->with(['radio', 'checkbox']);

it('leaves a subtotal or total to be made a live region by the page, and read as a whole', function (string $partial, string $text): void {
    // Expect no live region in the markup, because the page writes each amount once as it loads
    expect(renderMedicinesPartial($partial, []))
        ->toMatch('/<p [^>]*aria-atomic="true">[^<]*<span '.$text.'>/')
        ->not->toContain('aria-live');
})->with([
    'option' => ['option', 'data-option-line-total-text'],
    'product' => ['product', 'data-product-line-total-text'],
    'total' => ['total', 'data-total-display-text'],
]);

it("names each replicator set's controls with the set's label and position", function (): void {
    // Render two rows and a template of one set type
    $set = ['type' => 'contact', 'display' => "Mom's contact", 'set_values' => '{}'];
    $child = ['id' => 'form-child', 'field' => '<input id="form-child">', 'show_field' => 'true', 'instructions' => 'Help'];
    $html = renderMedicinesPartial('replicator', [
        'replicator_rows' => [
            [...$set, 'index' => 0, 'enabled' => true, 'fields' => [$child]],
            [...$set, 'index' => 1, 'enabled' => true, 'fields' => [$child]],
        ],
        'replicator_set_templates' => [[...$set, 'fields' => [$child]]],
        'replicator_min_sets' => 0,
        'replicator_index_token' => 'TOKEN',
    ]);

    // Expect a name of its own on each row's controls
    foreach (['Remove', 'Enabled'] as $name) {
        expect($html)->toContain('data-replicator-name="'.$name.'" aria-label="'.$name.' Mom&#039;s contact 1"')
            ->toContain('data-replicator-name="'.$name.'" aria-label="'.$name.' Mom&#039;s contact 2"')
            ->and(substr_count($html, 'data-replicator-name="'.$name.'"'))->toBe(3);
    }

    // Expect the label the engine names a set from, and the instructions id, on the template as well
    expect(substr_count($html, 'data-replicator-set-label="Mom&#039;s contact"'))->toBe(3)
        ->and(substr_count($html, 'id="form-child-instructions"'))->toBe(3);
});

it('names a replicator field that has no input of its own id as a group', function (bool $isGroup): void {
    // Render one field in a row and in a template
    $child = ['id' => 'form-child', 'field' => '<i></i>', 'show_field' => 'true', 'display' => 'Address', 'is_group' => $isGroup];
    $set = ['type' => 'contact', 'display' => 'Contact', 'set_values' => '{}', 'fields' => [$child]];
    $html = renderMedicinesPartial('replicator', [
        'replicator_rows' => [[...$set, 'index' => 0, 'enabled' => true]],
        'replicator_set_templates' => [$set],
        'replicator_min_sets' => 0,
        'replicator_index_token' => 'TOKEN',
    ]);

    // Expect the group and its name in both places, or the plain label in both
    expect(substr_count($html, 'role="group" aria-labelledby="form-child-label"'))->toBe($isGroup ? 2 : 0)
        ->and(substr_count($html, '<label id="form-child-label">Address'))->toBe($isGroup ? 2 : 0)
        ->and(substr_count($html, '<label for="form-child">Address'))->toBe($isGroup ? 0 : 2);
})->with(['a group' => true, 'one input' => false]);
