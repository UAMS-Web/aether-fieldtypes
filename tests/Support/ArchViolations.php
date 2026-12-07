<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Fieldtypes\Tests\Support;

/**
 * One deliberate violation of the function rules in `tests/Unit/ArchitectureTest.php`.
 *
 * The add-on's `src/` holds none of these, so the controls point at this class: the matcher a rule
 * uses has to see the violation here, or the rule would pass on any tree. Nothing calls this class;
 * it exists only to be read by `arch()`.
 */
final class ArchViolations
{
    /**
     * Call a debugging function and a network function.
     *
     * @return list<mixed>
     */
    public function violate(): array
    {
        var_dump('violation');

        return [curl_init()];
    }
}
