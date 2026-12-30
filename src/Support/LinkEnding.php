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
     * What a query or a fragment may hold: the characters RFC 3986 allows there,
     * plus quotes and `[` and `]` (common in query names) and letters outside ASCII, which browsers encode. A
     * `%` starts two hexadecimal digits.
     */
    private const string PART = '(?:[A-Za-z0-9\-._~!$&\'"()*+,;=:@\/?\[\]]|%[0-9A-Fa-f]{2}|[^\x00-\x7F\p{C}\p{Z}])';

    /**
     * An ending: a query, a fragment or both, with something after the first symbol.
     */
    private const string PATTERN = '/\A(?=[?#].)(?:\?'.self::PART.'*)?(?:#'.self::PART.'*)?\z/u';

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
     * Which part of an ending is refused.
     *
     * @param  string  $ending  The text after the entry's ID.
     * @return string|null `query` or `fragment`, or null when the ending does not start with either.
     */
    public static function refusedPart(string $ending): ?string
    {
        $query = substr($ending, 0, strcspn($ending, '#'));

        if (str_starts_with($query, '?')) {
            return $query !== '?' && ! self::isValid($query) ? 'query' : 'fragment';
        }

        return str_starts_with($ending, '#') ? 'fragment' : null;
    }

    /**
     * Add an ending to an address. The ending's query joins one the address already has, and its
     * fragment replaces the address's fragment. Quotes are percent-encoded, so the address cannot
     * end an HTML attribute it is printed in.
     *
     * @param  string  $url  The entry's address.
     * @param  string  $ending  A valid ending.
     */
    public static function append(string $url, string $ending): string
    {
        $ending = strtr($ending, ['"' => '%22', "'" => '%27']);
        $address = explode('#', $url);
        $added = explode('#', $ending);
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
