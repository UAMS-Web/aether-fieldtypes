<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Fieldtypes\Support;

use Statamic\Fields\Value;
use Statamic\Fieldtypes\Link\ArrayableLink;

/**
 * A link to an entry whose address carries a query or fragment. Everything but the address is
 * read from the entry, as core's link reads it.
 */
final class ArrayableEntryLink extends ArrayableLink
{
    /**
     * Wrap a linked entry.
     *
     * @param  mixed  $entry  The linked entry, or what core resolved when there is none.
     * @param  array<string, mixed>  $extra  Core's link settings.
     * @param  string  $ending  The query or fragment to add to the address.
     */
    public function __construct($entry, array $extra, private readonly string $ending)
    {
        parent::__construct($entry, $extra);
    }

    /**
     * The entry's address with the ending.
     *
     * @return string|null Null when there is no address to add to.
     */
    #[\Override]
    public function url()
    {
        // A missing entry gives what core gives for one
        if (! is_object($this->value)) {
            return null;
        }

        $url = parent::url();

        return is_string($url) ? LinkEnding::append($url, $this->ending) : null;
    }

    /**
     * The entry's values, with the ending on its addresses.
     *
     * @return mixed
     */
    #[\Override]
    public function toArray()
    {
        return $this->withEnding(parent::toArray());
    }

    /**
     * The entry's shallow values, with the ending on its addresses.
     */
    #[\Override]
    #[\ReturnTypeWillChange]
    public function jsonSerialize(): mixed
    {
        return $this->withEnding(parent::jsonSerialize());
    }

    /**
     * Put the ending on the address values a template or API reads.
     *
     * @param  mixed  $values  The values core's link returned.
     * @return mixed
     */
    private function withEnding($values)
    {
        if (! is_object($this->value) || ! is_array($values)) {
            return $values;
        }

        foreach (['url', 'permalink'] as $key) {
            $held = $values[$key] ?? null;
            $address = $held instanceof Value ? $held->value() : $held;

            // Leave out an address the values do not hold, or that is empty
            if (! is_string($address)) {
                continue;
            }

            // `url` follows the field's across-sites setting; `permalink` is already absolute
            $values[$key] = $key === 'url' ? $this->url() : LinkEnding::append($address, $this->ending);
        }

        return $values;
    }
}
