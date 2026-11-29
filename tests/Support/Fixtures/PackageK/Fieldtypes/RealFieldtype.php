<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Fieldtypes\Tests\Support\Fixtures\PackageK\Fieldtypes;

use Statamic\Fields\Fieldtype;

/**
 * Fixture concrete fieldtype in the `Fieldtypes` folder, which Statamic registers.
 */
final class RealFieldtype extends Fieldtype
{
    use SharedBehavior;
}
