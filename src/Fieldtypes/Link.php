<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Fieldtypes\Fieldtypes;

use Closure;
use Illuminate\Translation\PotentiallyTranslatedString;
use Statamic\Entries\Entry;
use Statamic\Fields\Field;
use Statamic\Fieldtypes\Link\ArrayableLink;
use Statamic\Fieldtypes\Link as CoreLink;
use UAMSWeb\Aether\Fieldtypes\Support\ArrayableEntryLink;
use UAMSWeb\Aether\Fieldtypes\Support\LinkEnding;

/**
 * Core's Link fieldtype, whose Entry option can also hold a query or fragment.
 *
 * It takes core's `link` handle, so every Link field uses it. A value with no ending is handled
 * by core unchanged.
 */
class Link extends CoreLink
{
    /**
     * The Control Panel component, which renders core's and adds the ending's text field.
     */
    #[\Override]
    public function component(): string
    {
        return 'aether_link';
    }

    /**
     * Core's rules, plus one for what may follow an entry.
     *
     * @return array<int|string, mixed>
     */
    #[\Override]
    public function rules(): array
    {
        return [
            ...parent::rules(),
            function (string $attribute, mixed $value, Closure $fail): void {
                /** @var Closure(string): PotentiallyTranslatedString $fail */
                [$reference, $ending] = $this->splitValue($value);

                if ($ending === '') {
                    return;
                }

                if (! LinkEnding::isValid($ending)) {
                    $fail('After the entry, enter a section starting with # or a query starting with ?, without spaces or quotes.')->translate();

                    return;
                }

                $field = $this->currentField();
                $parent = $field->parent();

                // Core refuses a redirect to itself only when the value has no ending
                if ($field->handle() === 'redirect' && $parent instanceof Entry && is_string($id = $parent->id()) && $reference === LinkEnding::ENTRY_PREFIX.$id) {
                    $fail('statamic::validation.link_cannot_reference_itself')->translate();
                }
            },
        ];
    }

    /**
     * The link a template reads.
     *
     * @param  mixed  $value  The stored value.
     * @return mixed
     */
    #[\Override]
    public function augment($value)
    {
        [$reference, $ending] = $this->splitValue($value);

        if (! LinkEnding::isValid($ending)) {
            return parent::augment($value);
        }

        // Resolve the entry without the ending, so its values stay readable
        $link = parent::augment($reference);
        assert($link instanceof ArrayableLink);

        /** @var array<string, mixed> $extra */
        $extra = $link->extra();

        return new ArrayableEntryLink($link->value(), $extra, $ending);
    }

    /**
     * The list column's link to the entry, with the ending on its address.
     *
     * @param  mixed  $data  The stored value.
     * @return mixed
     */
    #[\Override]
    public function preProcessIndex($data)
    {
        [$reference, $ending] = $this->splitValue($data);

        if (! LinkEnding::isValid($ending)) {
            return parent::preProcessIndex($data);
        }

        $index = parent::preProcessIndex($reference);

        if (is_array($index) && is_string($index['url'] ?? null)) {
            $index['url'] = LinkEnding::append($index['url'], $ending);
        }

        return $index;
    }

    /**
     * Core's meta for the bare entry, so its picker shows the selection.
     *
     * @return mixed
     */
    #[\Override]
    public function preload()
    {
        $field = $this->currentField();
        [$reference, $ending] = $this->splitValue($field->value());

        if ($ending === '') {
            return parent::preload();
        }

        $this->field = (clone $field)->setValue($reference);

        try {
            return parent::preload();
        } finally {
            $this->field = $field;
        }
    }

    /**
     * Include the settings link types added to core's class, such as the entry's collections.
     *
     * @return array<int|string, mixed>
     */
    #[\Override]
    protected function extraConfigFieldItems(): array
    {
        /** @var array<class-string, array<int|string, mixed>> $added */
        $added = self::$extraConfigFields;

        return array_merge($added[CoreLink::class] ?? [], parent::extraConfigFieldItems());
    }

    /**
     * The field this fieldtype was given.
     */
    private function currentField(): Field
    {
        $field = $this->field;
        assert($field instanceof Field);

        return $field;
    }

    /**
     * Split an entry value into its bare reference and its ending.
     *
     * @param  mixed  $value  A stored value.
     * @return array{0: mixed, 1: string} The value and an empty ending when it is not an entry.
     */
    private function splitValue($value): array
    {
        if (! is_string($value) || ! str_starts_with($value, LinkEnding::ENTRY_PREFIX)) {
            return [$value, ''];
        }

        [$id, $ending] = LinkEnding::split(substr($value, strlen(LinkEnding::ENTRY_PREFIX)));

        return [LinkEnding::ENTRY_PREFIX.$id, $ending];
    }
}
