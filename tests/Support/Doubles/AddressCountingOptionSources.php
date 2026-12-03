<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Fieldtypes\Tests\Support\Doubles;

use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Address;

/**
 * An Address that counts how often its subfield definitions build each option list, so a
 * test can show the lists are built once and then read from the method's cache.
 */
final class AddressCountingOptionSources extends Address
{
    /**
     * How many times each option list was built since the last reset.
     *
     * @var array{countries: int, states: int, provinces: int}
     */
    public static array $builds = ['countries' => 0, 'states' => 0, 'provinces' => 0];

    /**
     * Expose the subfield definitions the parent builds.
     *
     * @return list<array<string, mixed>> Subfield definition maps
     */
    public function definitions(): array
    {
        return $this->getSubfieldDefinitions();
    }

    /**
     * Count a build of the country options.
     *
     * @return array<string, string> The parent's country options
     */
    #[\Override]
    protected function getCountryOptions(): array
    {
        self::$builds['countries']++;

        return parent::getCountryOptions();
    }

    /**
     * Count a build of the US states and territories.
     *
     * @return array<string, string> The parent's state options
     */
    #[\Override]
    protected function getUsStatesAndTerritories(): array
    {
        self::$builds['states']++;

        return parent::getUsStatesAndTerritories();
    }

    /**
     * Count a build of the Canadian provinces and territories.
     *
     * @return array<string, string> The parent's province options
     */
    #[\Override]
    protected function getCanadianProvincesAndTerritories(): array
    {
        self::$builds['provinces']++;

        return parent::getCanadianProvincesAndTerritories();
    }
}
