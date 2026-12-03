<?php

declare(strict_types=1);

use Statamic\Fields\Fieldtype;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Audio;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Date;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Html;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Lists;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Replicator;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Section;

/**
 * Pins the property defaults of the assets, date and structure fieldtypes.
 *
 * A property default holds no executable line, so mutation coverage reports its mutants
 * uncovered; each of these properties carries a `@pest-mutate-ignore` annotation that names
 * this file. The value is read from the instance rather than through `selectableInForms()`,
 * which a host can override from a service provider.
 *
 * @command  vendor/bin/pest tests/Integration/Fieldtypes/FieldtypePropertyDefaultsTest.php
 */
it('declares the property default', function (string $class, string $property, mixed $expected): void {
    /** @var Fieldtype $fieldtype */
    $fieldtype = new $class;

    expect((fn (): mixed => $this->{$property})->call($fieldtype))->toBe($expected);
})->with([
    'Audio keywords' => [Audio::class, 'keywords', ['audio', 'sound', 'music', 'mp3', 'podcast']],
    'Date selectable in forms' => [Date::class, 'selectableInForms', true],
    'Html selectable in forms' => [Html::class, 'selectableInForms', false],
    'Lists selectable in forms' => [Lists::class, 'selectableInForms', true],
    'Replicator selectable in forms' => [Replicator::class, 'selectableInForms', true],
    'Section selectable in forms' => [Section::class, 'selectableInForms', true],
]);
