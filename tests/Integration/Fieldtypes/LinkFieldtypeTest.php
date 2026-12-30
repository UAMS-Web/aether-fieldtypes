<?php

declare(strict_types=1);

use Facades\Statamic\Routing\ResolveRedirect;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Statamic\Auth\File\User as FileUser;
use Statamic\Entries\Collection as CollectionItem;
use Statamic\Entries\Entry as EntryItem;
use Statamic\Facades\Antlers;
use Statamic\Facades\Blink;
use Statamic\Facades\Collection as CollectionFacade;
use Statamic\Facades\Entry;
use Statamic\Facades\Site;
use Statamic\Facades\Stache;
use Statamic\Facades\User;
use Statamic\Fields\Field;
use Statamic\Fields\Value;
use Statamic\Fieldtypes\Bard;
use Statamic\Fieldtypes\Link\ArrayableLink;
use Statamic\Fieldtypes\Link as CoreLink;
use Statamic\Stache\Stores\Store;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Link;
use UAMSWeb\Aether\Fieldtypes\LinkTypes\EntryLinkType;
use UAMSWeb\Aether\Fieldtypes\Support\ArrayableEntryLink;

/**
 * A Link field that points at an entry can also hold a query or fragment
 * (UAMS-Web/aether-fieldtypes#400), which Statamic's own field cannot.
 *
 * @command vendor/bin/pest tests/Integration/Fieldtypes/LinkFieldtypeTest.php
 */

/**
 * The fieldtype of a `link` field.
 *
 * @param  array<string, mixed>  $config
 */
function linkField(mixed $value = null, array $config = [], ?object $parent = null, string $handle = 'destination'): Link
{
    $field = new Field($handle, ['type' => 'link', ...$config]);
    $field->setValue($value);
    $field->setParent($parent);

    $fieldtype = $field->fieldtype();
    if (! $fieldtype instanceof Link) {
        throw new RuntimeException("A link field did not take the add-on's fieldtype");
    }

    return $fieldtype;
}

/**
 * The validation messages a value draws.
 *
 * @return array<int, string>
 */
function linkErrors(string $value, ?object $parent = null, string $handle = 'destination'): array
{
    $validator = Validator::make(['link' => $value], ['link' => linkField($value, parent: $parent, handle: $handle)->rules()]);

    /** @var array<int, string> $messages */
    $messages = $validator->errors()->get('link');

    return $messages;
}

/**
 * Render a template against the augmented value.
 *
 * @param  array<string, mixed>  $config
 */
function renderLink(string $template, string $value, array $config = []): string
{
    return (string) Antlers::parse($template, ['link' => new Value($value, 'link', linkField($value, $config))]);
}

/**
 * A `places` entry whose slug is its ID.
 */
function placeEntry(string $id, string $site, string $title): EntryItem
{
    /** @var EntryItem $entry */
    $entry = Entry::make();
    $entry->collection('places');
    $entry->locale($site);
    $entry->id($id);
    $entry->slug($id);
    $entry->data(['title' => $title]);

    return $entry;
}

beforeEach(function (): void {
    // Other tests leave single-site entries in the shared stores, which a multisite Stache cannot read
    $this->content = sys_get_temp_dir().'/link-fieldtype-'.uniqid();

    foreach (['collections', 'entries'] as $handle) {
        $store = Stache::store($handle);
        if (! $store instanceof Store) {
            throw new RuntimeException("The {$handle} store is missing");
        }

        $store->directory($this->content.'/collections');
    }
    Stache::clear();

    config(['statamic.system.multisite' => true]);
    Site::setSites([
        'default' => ['name' => 'Default', 'url' => 'http://localhost/', 'locale' => 'en_US'],
        'fr' => ['name' => 'French', 'url' => 'http://localhost/fr/', 'locale' => 'fr_FR'],
    ]);

    /** @var CollectionItem $places */
    $places = CollectionFacade::make('places');
    $places->sites(['default', 'fr']);
    $places->routes(['default' => 'places/{slug}', 'fr' => 'french-places/{slug}']);
    $places->save();

    $visit = placeEntry('visit', 'default', 'Visit');
    $visit->save();

    $french = placeEntry('visiter', 'fr', 'Visiter');
    $french->origin($visit);
    $french->save();
});

afterEach(function (): void {
    Stache::clear();
    File::deleteDirectory($this->content);
});

it("takes the place of core's field and its Entry link type", function (): void {
    // linkField() throws unless a link field takes the add-on's class
    expect(linkField()->component())->toBe('aether_link')
        ->and(linkField()->indexComponent())->toBe('link')
        ->and(CoreLink::resolveType('entry'))->toBeInstanceOf(EntryLinkType::class);
});

it("keeps the settings of core's field", function (): void {
    expect(linkField()->configFields()->all()->keys()->all())
        ->toContain('default_option', 'collections', 'select_across_sites', 'container');
});

it("prints the entry's address with the ending, and still reads the entry", function (string $ending): void {
    expect(renderLink('{{ link }}|{{ link:url }}|{{ link:title }}', 'entry::visit'.$ending))
        ->toBe("/places/visit{$ending}|/places/visit{$ending}|Visit");
})->with(['#hours', '?type=x', '?type=x#hours']);

it('puts the ending on the absolute address across sites', function (): void {
    expect(renderLink('{{ link }}|{{ link:url }}|{{ link:permalink }}', 'entry::visit#hours', ['select_across_sites' => true]))
        ->toBe(implode('|', array_fill(0, 3, 'http://localhost/places/visit#hours')));
});

it('takes the entry in the site being viewed', function (): void {
    Site::setCurrent('fr');

    expect(renderLink('{{ link }}|{{ link:title }}', 'entry::visit#hours'))->toBe('/fr/french-places/visiter#hours|Visiter');
});

it('gives the ending to an API response', function (): void {
    /** @var ArrayableEntryLink $link */
    $link = linkField('entry::visit#hours')->augment('entry::visit#hours');
    /** @var array{url: string} $response */
    $response = $link->jsonSerialize();

    expect($response['url'])->toBe('/places/visit#hours');
});

it('follows the entry when its slug changes', function (): void {
    $entry = Entry::find('visit');
    if (! $entry instanceof EntryItem) {
        throw new RuntimeException('The entry to rename is missing');
    }

    $entry->slug('plan');
    $entry->save();
    Blink::flush();

    expect(renderLink('{{ link }}', 'entry::visit#hours'))->toBe('/places/plan#hours');
});

it('leaves a value with no ending as core has it', function (): void {
    /** @var ArrayableLink $link */
    $link = linkField('entry::visit')->augment('entry::visit');

    expect($link::class)->toBe(ArrayableLink::class)
        ->and($link->url())->toBe('/places/visit')
        ->and(linkField('entry::visit')->process('entry::visit'))->toBe('entry::visit')
        ->and(linkField()->process('entry::visit#hours'))->toBe('entry::visit#hours');
});

it('gives a missing entry what core gives it', function (): void {
    expect(renderLink('[{{ link }}]', 'entry::gone#hours'))->toBe(renderLink('[{{ link }}]', 'entry::gone'))->toBe('[]')
        ->and(linkField()->preProcessIndex('entry::gone#hours'))->toBeNull()
        ->and(ResolveRedirect::resolve('entry::gone#hours'))->toBe(404);
});

it('sends a redirect to the address with the ending', function (): void {
    expect(ResolveRedirect::resolve('entry::visit?type=x#hours'))->toBe('/places/visit?type=x#hours');
});

it('lists the entry with the ending on its address', function (): void {
    expect(linkField()->preProcessIndex('entry::visit#hours'))
        ->toBe(['type' => 'entry', 'url' => '/places/visit#hours', 'icon' => 'collections']);
});

it('hands the picker the bare entry', function (): void {
    /** @var FileUser $editor */
    $editor = User::make();
    $editor->id('editor');
    $editor->makeSuper();
    $this->actingAs($editor);

    $fieldtype = linkField('entry::visit#hours');
    /** @var array{initialOption: string, types: array{entry: array{selected: array<int, string>}}} $meta */
    $meta = $fieldtype->preload();

    expect($meta['initialOption'])->toBe('entry')
        ->and($meta['types']['entry']['selected'])->toBe(['visit'])
        ->and($fieldtype->field()?->value())->toBe('entry::visit#hours');
});

it('accepts an entry with a query or fragment', function (string $value): void {
    expect(linkErrors($value))->toBe([]);
})->with(['entry::visit', 'entry::visit#hours', 'entry::visit?type=x#hours', 'https://example.com/a b']);

it('refuses anything else after an entry and says what is allowed', function (string $value): void {
    expect(linkErrors($value))->toHaveCount(1)
        ->and(linkErrors($value)[0])->toContain('cannot hold spaces');
})->with(['entry::visit#two words', 'entry::visit#"><script>']);

it('refuses a redirect to the entry itself, ending or not', function (string $value): void {
    expect(linkErrors($value, Entry::find('visit'), 'redirect'))->toHaveCount(1);
})->with(['entry::visit', 'entry::visit#hours']);

it('still gives the text editor the linked entry for its link button', function (string $ending): void {
    /** @var FileUser $editor */
    $editor = User::make();
    $editor->id('editor');
    $editor->makeSuper();
    $this->actingAs($editor);

    /** @var Bard $bard */
    $bard = (new Bard)->setField(new Field('body', ['type' => 'bard']));
    /** @var array<string, array{title: string}> $links */
    $links = $bard->getLinkData([
        ['type' => 'text', 'text' => 'Hours', 'marks' => [['type' => 'link', 'attrs' => ['href' => 'statamic://entry::visit'.$ending]]]],
    ]);

    expect($links['entry::visit']['title'])->toBe('Visit');
})->with(['', '#hours', '?type=x#hours']);

it('refuses only a redirect that points at its own entry', function (): void {
    $visit = Entry::find('visit');
    $french = Entry::find('visiter');

    expect(linkErrors('entry::visit#hours', parent: $visit, handle: 'redirect'))->toHaveCount(1)
        ->and(linkErrors('entry::visit#hours', parent: $french, handle: 'redirect'))->toBe([])
        ->and(linkErrors('entry::visit#hours', parent: $visit))->toBe([])
        ->and(linkErrors('entry::visit#hours', handle: 'redirect'))->toBe([]);
});

it("keeps the default site's address when the link type is not asked to localize", function (): void {
    Site::setCurrent('fr');

    /** @var EntryLinkType $type */
    $type = CoreLink::resolveType('entry');

    expect($type->resolve('visit#hours'))->toBe('/places/visit#hours');
});

it('gives a missing entry no address in an API response', function (): void {
    /** @var ArrayableEntryLink $link */
    $link = linkField('entry::gone#hours')->augment('entry::gone#hours');

    expect($link->toArray())->toBe(['url' => null])
        ->and($link->jsonSerialize())->toBe(['url' => null]);
});

it('keeps a setting appended to its own class', function (): void {
    Link::appendConfigField('link_probe', ['type' => 'text']);

    expect(linkField()->configFields()->all()->keys()->all())->toContain('link_probe', 'collections');
});

it('says which part of the ending is wrong', function (string $value, string $message): void {
    /** @var non-empty-string $message */
    expect(linkErrors($value))->toHaveCount(1)
        ->and(linkErrors($value)[0])->toStartWith($message);
})->with([
    ['entry::visit?a b', 'The query cannot hold'],
    ['entry::visit?a=1#100%', 'The fragment cannot hold'],
    ['entry::visit hours', 'After the entry, only a query'],
]);

it('prints quotes encoded and stores them as typed', function (): void {
    $value = 'entry::visit?q=o\'clock#"a"';

    expect(linkErrors($value))->toBe([])
        ->and(renderLink('{{ link }}', $value))->toBe('/places/visit?q=o%27clock#%22a%22')
        ->and(ResolveRedirect::resolve($value))->toBe('/places/visit?q=o%27clock#%22a%22')
        ->and(linkField()->process($value))->toBe($value);
});
