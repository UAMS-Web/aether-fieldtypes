<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Fieldtypes\Tests\Support\Fixtures\PackageL;

use Statamic\Providers\AddonServiceProvider;
use UAMSWeb\Aether\Fieldtypes\Tests\Support\Fixtures\PackageK\Fieldtypes\SharedBehavior;

/**
 * Fixture provider that lists a trait as a fieldtype, which Statamic fails on, so the check reports it.
 */
final class PackageLProvider extends AddonServiceProvider
{
    /** @var list<string> */
    protected $fieldtypes = [SharedBehavior::class];
}
