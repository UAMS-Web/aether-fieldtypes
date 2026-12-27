<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Fieldtypes\Scopes;

use Illuminate\Support\Arr;
use Statamic\Assets\QueryBuilder;
use Statamic\Query\Scopes\Scope;
use UAMSWeb\Aether\Enums\MimeType;

/**
 * Asset query scope that filters assets by file type.
 *
 * Resolves the allowed file types from encoded query scope handles, such as:
 * - assets_by_file_type_image                 (every `image/*` MIME type)
 * - assets_by_file_type_application_pdf       (the one `application/pdf` MIME type)
 * - assets_by_file_type_image + ..._application_pdf   (either)
 *
 * A suffix is either a MIME category (the first segment of a MIME type, as
 * `MimeType::getCategories()` lists them) or the lowercased value of a `MimeType`
 * enum case. These are the handles `Assets::encodedFileTypeScopeHandles()` writes
 * into `query_scopes`. The allowed types are a union: an asset matches when its
 * MIME type belongs to any encoded category or equals any encoded case.
 *
 * Mirrors {@see AssetsByFileSize}: the data travels in the encoded handle names,
 * and the base `assets_by_file_type` handle's apply() decodes them. The encoded
 * handles are deliberately NOT registered as aliases; an unregistered handle in
 * `query_scopes` is skipped by Statamic's scope resolver, while this base scope
 * still reads it as data.
 *
 * A suffix that is neither a known category nor a known enum case is ignored,
 * and with no usable suffix the scope does nothing. It never narrows the browser
 * to an empty result because of a handle it cannot read.
 */
class AssetsByFileType extends Scope
{
    /**
     * Scope handle for registration and config.
     *
     * @var string
     */
    protected static $handle = 'assets_by_file_type';

    /**
     * Apply the scope to the asset query.
     *
     * Keeps only assets whose MIME type matches an encoded category or enum case.
     * No-op when no usable encoded handle is present.
     *
     * @param  QueryBuilder  $query  Asset query builder (has where() from parent)
     * @param  array<string, mixed>  $values  Request values (e.g. queryScopes)
     */
    public function apply(
        $query,
        $values
    ): void {
        // Decode the allowed categories and exact MIME types from the encoded handles.
        [$categories, $mimeTypes] = $this->allowedTypesFromScopeHandles($values);

        // Leave the query alone when no usable type was encoded.
        if ($categories === [] && $mimeTypes === []) {
            // Nothing to narrow.
            return;
        }

        // Keep an asset that matches ANY allowed category or MIME type. The closure's parameter is left
        // untyped: a site that keeps its assets in the database passes a different builder class than the
        // Stache's, and a closure typed for the Stache's would stop with a TypeError there.
        $query->where(function ($group) use ($categories, $mimeTypes): void {
            // Name the builder the group behaves as, for static analysis only.
            /** @var QueryBuilder $narrow */
            $narrow = $group;

            // Match every MIME type under each allowed category.
            foreach ($categories as $category) {
                // The category is the first segment of the MIME type.
                $narrow->orWhere(
                    'mime_type',
                    'like',
                    $category.'/%'
                );
            }

            // Match each allowed exact MIME type.
            if ($mimeTypes !== []) {
                // One set membership test covers every exact type.
                $narrow->orWhereIn(
                    'mime_type',
                    $mimeTypes
                );
            }
        });

        // Clean up variables to free up memory.
        unset(
            $categories,
            $mimeTypes
        );
    }

    /**
     * Decode allowed categories and exact MIME types from encoded scope handles.
     *
     * @param  array<string, mixed>  $values
     * @return array{0: list<string>, 1: list<string>} [categories, MIME type strings]
     */
    private function allowedTypesFromScopeHandles(array $values): array
    {
        // Load the known categories once for this decode.
        $knownCategories = MimeType::getCategories();

        // Initialize the resolved allow-lists.
        $categories = [];
        $mimeTypes = [];

        // Resolve each suffix as a category or an enum case value.
        foreach ($this->encodedScopeSuffixes($values) as $suffix) {
            // A known category allows every MIME type under it.
            // Equivalent: the suffix and every category are non-numeric strings, so a loose
            // comparison matches exactly what the strict one does.
            // @pest-mutate-ignore: TrueToFalse
            if (\in_array($suffix, $knownCategories, true)) {
                // Record the category once.
                $categories[] = $suffix;

                // Move on to the next suffix.
                continue;
            }

            // Otherwise resolve the suffix to the enum case it names.
            $mimeType = $this->mimeTypeForSuffix($suffix);

            // Record the exact MIME type when the suffix named a case.
            if ($mimeType !== null) {
                // Record the MIME type string the asset reports.
                $mimeTypes[] = $mimeType;
            }
        }

        // Return both allow-lists, deduplicated (case-folded handles can repeat a type).
        return [
            // Equivalent: apply() only iterates the categories, so their keys are never read.
            // @pest-mutate-ignore: UnwrapArrayValues
            array_values(array_unique($categories)),
            array_values(array_unique($mimeTypes)),
        ];
    }

    /**
     * Resolve a lowercased enum case value to its MIME type string.
     *
     * @return string|null The MIME type, or null when no case has that value.
     */
    private function mimeTypeForSuffix(string $suffix): ?string
    {
        // Enum case values are upper snake case; the handle lowercases them.
        $case = MimeType::tryFrom(strtoupper($suffix));

        // Report the MIME type of the matching case, if any.
        return $case?->mimeType();
    }

    /**
     * Extract encoded suffixes from query scope handles.
     *
     * @param  array<string, mixed>  $values
     * @return array<int, string>
     */
    private function encodedScopeSuffixes(array $values): array
    {
        // Extract query scope handles from contextual values.
        $queryScopes = Arr::wrap($values['queryScopes'] ?? []);

        // Initialize the encoded-handle prefix.
        $prefix = static::$handle.'_';

        // Initialize extracted suffix collection.
        $suffixes = [];

        // Parse each query scope and collect matching encoded suffixes.
        foreach ($queryScopes as $queryScope) {
            // Skip values that are not strings or lack the encoded prefix.
            if (! \is_string($queryScope) || ! str_starts_with($queryScope, $prefix)) {
                // Not an encoded type handle.
                continue;
            }

            // Add the lowercased suffix to the collection (an empty one names no category
            // and no MIME type, so it resolves to nothing).
            $suffixes[] = strtolower(substr($queryScope, \strlen($prefix)));
        }

        // Return the suffixes; allowedTypesFromScopeHandles() dedupes what they resolve to.
        return $suffixes;
    }
}
