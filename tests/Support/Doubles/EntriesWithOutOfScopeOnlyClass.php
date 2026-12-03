<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Fieldtypes\Tests\Support\Doubles;

use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Entries;

/**
 * An Entries picker whose scope class offers outOfScopeEntryIds() but not appliesTo().
 */
final class EntriesWithOutOfScopeOnlyClass extends Entries
{
    protected const string PEOPLE_EDITING_SCOPE = OutOfScopeOnlyEditingScope::class;
}
