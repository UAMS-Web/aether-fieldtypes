<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Fieldtypes\LinkTypes;

use Statamic\Entries\Entry;
use Statamic\Fieldtypes\Link\EntryLinkType as CoreEntryLinkType;
use UAMSWeb\Aether\Fieldtypes\Support\LinkEnding;

/**
 * Core's Entry link type, which also reads a query or fragment stored after the entry's ID.
 *
 * With no ending it answers as core does, with the entry. With one it answers with the entry's
 * address and the ending, which is what redirects and the list column need. The Link fieldtype
 * resolves the bare ID itself when it augments, so a template still reads the entry.
 */
class EntryLinkType extends CoreEntryLinkType
{
    /**
     * Resolve a stored entry reference.
     *
     * @param  string  $id  What follows `entry::`.
     * @param  mixed  $parent  The entry or term the value belongs to.
     * @param  bool  $localize  Whether to take the entry in the parent's site.
     * @return mixed The entry, its address with the ending, or null when there is no such entry.
     */
    #[\Override]
    public function resolve(string $id, $parent = null, bool $localize = false): mixed
    {
        [$entryId, $ending] = LinkEnding::split($id);

        // Leave anything that is not an ending to core, which finds no such entry
        if (! LinkEnding::isValid($ending)) {
            return parent::resolve($id, $parent, $localize);
        }

        $entry = parent::resolve($entryId, $parent, $localize);
        $url = $entry instanceof Entry ? $entry->url() : null;

        return is_string($url) ? LinkEnding::append($url, $ending) : null;
    }
}
