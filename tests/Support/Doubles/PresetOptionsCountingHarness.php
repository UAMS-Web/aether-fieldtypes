<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Fieldtypes\Tests\Support\Doubles;

use UAMSWeb\Aether\Fieldtypes\Traits\PresetOptions;

/**
 * A Select fieldtype using the PresetOptions trait that counts how often each
 * large option list is built, so a test can show a list is built only for a field
 * that selects it, and only once.
 */
final class PresetOptionsCountingHarness extends PresetOptionsHarnessParent
{
    use PresetOptions {
        getCountryOptions as private traitCountryOptions;
        getCurrencyOptions as private traitCurrencyOptions;
    }

    /** @var string */
    protected static $handle = 'preset_options_counting_harness';

    /**
     * How many times each list was built since the last reset.
     *
     * @var array{countries: int, currencies: int}
     */
    public static array $builds = ['countries' => 0, 'currencies' => 0];

    /** @return array<array-key, mixed> */
    public function options(): array
    {
        return $this->getOptionsWithPreset();
    }

    /**
     * Read a large preset list by its source name.
     *
     * @return array<string, string> The list, or an empty array for an unknown source
     */
    public function lazy(string $source): array
    {
        return $this->getLazyPresetOptions($source);
    }

    /**
     * Count a build of the country options.
     *
     * @return array<string, string> The trait's country options
     */
    protected function getCountryOptions(): array
    {
        self::$builds['countries']++;

        return $this->traitCountryOptions();
    }

    /**
     * Count a build of the currency options.
     *
     * @return array<string, string> The trait's currency options
     */
    protected function getCurrencyOptions(): array
    {
        self::$builds['currencies']++;

        return $this->traitCurrencyOptions();
    }
}
