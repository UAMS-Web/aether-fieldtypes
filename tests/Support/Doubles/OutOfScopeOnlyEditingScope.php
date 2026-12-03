<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Fieldtypes\Tests\Support\Doubles;

/**
 * A class that sits where the people editing scope sits and offers outOfScopeEntryIds() but not appliesTo().
 */
final class OutOfScopeOnlyEditingScope
{
    /**
     * The ids this scope would exclude.
     *
     * @return list<string> Never any
     */
    public function outOfScopeEntryIds(): array
    {
        return [];
    }
}
