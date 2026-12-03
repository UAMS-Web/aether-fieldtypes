<?php

declare(strict_types=1);

use Statamic\Fields\Fieldtype;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Address;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Consent;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\DateFieldSelect;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Gps;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\MaskField;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Name;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Option;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\PartialDate;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Signature;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Total;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Trigger;

/**
 * Pins the property defaults of the form composite fieldtypes.
 *
 * A property default holds no executable line, so mutation coverage reports its mutants
 * uncovered; each of these properties carries a `@pest-mutate-ignore` annotation that names
 * this file. The value is read from the instance rather than through `selectableInForms()`,
 * which a host can override from a service provider.
 *
 * @command  vendor/bin/pest tests/Integration/Fieldtypes/FormCompositePropertyDefaultsTest.php
 */
it('declares the property default', function (string $class, string $property, mixed $expected): void {
    /** @var Fieldtype $fieldtype */
    $fieldtype = new $class;

    expect((fn (): mixed => $this->{$property})->call($fieldtype))->toBe($expected);
})->with([
    'Address selectable in forms' => [Address::class, 'selectableInForms', true],
    'Consent defaultable' => [Consent::class, 'defaultable', false],
    'DateFieldSelect selectable' => [DateFieldSelect::class, 'selectable', false],
    'DateFieldSelect selectable in forms' => [DateFieldSelect::class, 'selectableInForms', false],
    'Gps selectable' => [Gps::class, 'selectable', true],
    'Gps selectable in forms' => [Gps::class, 'selectableInForms', false],
    'Gps categories' => [Gps::class, 'categories', ['special']],
    'Gps keywords' => [Gps::class, 'keywords', ['coordinates', 'geo', 'gps', 'latitude', 'location', 'longitude', 'map']],
    'MaskField selectable in forms' => [MaskField::class, 'selectableInForms', false],
    'MaskField categories' => [MaskField::class, 'categories', ['number', 'text', 'special']],
    'MaskField keywords' => [MaskField::class, 'keywords', [
        'all caps', 'all-caps', 'capitalize', 'case', 'character', 'characters', 'format', 'formatted',
        'formatting', 'imask', 'lowercase', 'mask', 'masking', 'pattern', 'patterns', 'regex', 'regexp',
        'regular expression', 'regular expressions', 'transform', 'uppercase',
    ]],
    'Name selectable in forms' => [Name::class, 'selectableInForms', true],
    'Option selectable' => [Option::class, 'selectable', true],
    'Option selectable in forms' => [Option::class, 'selectableInForms', true],
    'PartialDate categories' => [PartialDate::class, 'categories', ['special']],
    'PartialDate keywords' => [PartialDate::class, 'keywords', ['date', 'year', 'month', 'day', 'partial', 'calendar']],
    'PartialDate selectable in forms' => [PartialDate::class, 'selectableInForms', true],
    'Signature selectable in forms' => [Signature::class, 'selectableInForms', true],
    'Signature defaultable' => [Signature::class, 'defaultable', false],
    'Total selectable' => [Total::class, 'selectable', true],
    'Total selectable in forms' => [Total::class, 'selectableInForms', true],
    'Trigger categories' => [Trigger::class, 'categories', ['controls', 'special']],
    'Trigger selectable' => [Trigger::class, 'selectable', false],
    'Trigger selectable in forms' => [Trigger::class, 'selectableInForms', false],
    'Trigger localizable' => [Trigger::class, 'localizable', false],
    'Trigger validatable' => [Trigger::class, 'validatable', false],
    'Trigger defaultable' => [Trigger::class, 'defaultable', false],
]);
