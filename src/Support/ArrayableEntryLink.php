<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Fieldtypes\Support;

use Statamic\Entries\Entry;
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
        $url = $this->url();

        // A missing entry, or one with no address, keeps what core gives for it
        if ($url === null) {
            return $values;
        }

        /** @var array<string, mixed> $values */
        /** @var Entry $entry */
        $entry = $this->value;

        // `url` follows the field's across-sites setting; `permalink` is always absolute
        $values['url'] = $url;
        /** @var string $absolute An entry with an address also has an absolute one. */
        $absolute = $entry->absoluteUrl();
        $values['permalink'] = LinkEnding::append($absolute, $this->ending);

        return $values;
    }
}
