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
