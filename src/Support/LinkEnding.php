<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Fieldtypes\Support;

/**
 * The query and fragment a Link field stores after an entry's ID, such as `?type=x#hours` in
 * `entry::<id>?type=x#hours`.
 */
final class LinkEnding
{
    /**
     * The prefix a Link field stores before an entry's ID.
     */
    public const string ENTRY_PREFIX = 'entry::';

    /**
     * What an ending may be: a query, a fragment or both, with no space, quote, angle bracket or
     * backslash, because a template prints a link without escaping it.
     */
    private const string PATTERN = '/\A(?=[?#].)(?:\?[^#\s"\'<>`\\\\\p{C}]*)?(?:#[^#\s"\'<>`\\\\\p{C}]*)?\z/u';

    /**
     * Split what follows `entry::` into the entry's ID and the ending typed after it.
     *
     * @param  string  $reference  The ID, with or without an ending.
     * @return array{0: string, 1: string} The ID and the ending, which is empty when there is none.
     */
    public static function split(string $reference): array
    {
        $length = strcspn($reference, '?# ');

        return [substr($reference, 0, $length), substr($reference, $length)];
    }

    /**
     * Whether an ending is a query, a fragment or both.
     *
     * @param  string  $ending  The text after the entry's ID.
     */
    public static function isValid(string $ending): bool
    {
        return preg_match(self::PATTERN, $ending) === 1;
    }

    /**
     * Add an ending to an address. The ending's query joins one the address already has, and its
     * fragment replaces the address's fragment.
     *
     * @param  string  $url  The entry's address.
     * @param  string  $ending  A valid ending.
     */
    public static function append(string $url, string $ending): string
    {
        $address = explode('#', $url, 2);
        $added = explode('#', $ending, 2);
        $path = $address[0];
        $query = $added[0];

        // Join the two queries, keeping the address's own first
        if ($query !== '') {
            $path .= str_contains($path, '?') ? '&'.substr($query, 1) : $query;
        }

        $fragment = $added[1] ?? $address[1] ?? null;

        return $fragment === null ? $path : "{$path}#{$fragment}";
    }
}
