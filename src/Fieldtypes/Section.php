<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Fieldtypes\Fieldtypes;

use Statamic\Fieldtypes\Section as BaseSection;

/**
 * Application Section fieldtype; selectable in form blueprints.
 */
class Section extends BaseSection
{
    /**
     * Indicates whether the fieldtype is selectable in form blueprints.
     *
     * @var bool Indicates whether the fieldtype is selectable in form blueprints
     */
    // A property default holds no executable line, so coverage reports it uncovered although
    // tests/Integration/Fieldtypes/FieldtypePropertyDefaultsTest.php pins the value.
    // @pest-mutate-ignore: TrueToFalse
    protected $selectableInForms = true;
}
