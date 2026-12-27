<?php

declare(strict_types=1);

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\File;
use Illuminate\Testing\TestResponse;
use Statamic\Entries\Entry as EntryItem;
use Statamic\Entries\EntryCollection;
use Statamic\Facades\Antlers;
use Statamic\Facades\Blink;
use Statamic\Facades\Blueprint;
use Statamic\Facades\Collection as CollectionFacade;
use Statamic\Facades\Entry;
use Statamic\Facades\User;
use Statamic\Fields\Blueprint as BlueprintItem;
use Statamic\Fields\Field;
use Statamic\Fields\Value;
use Statamic\Query\StatusQueryBuilder;
use Symfony\Component\HttpFoundation\Response;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Entries;

/**
 * A computed `entries` field on a real Control Panel edit page
 * (UAMS-Web/uams-statamic#500). The computed returns an `EntryCollection`, which
 * used to reach `findEntry()` as an array key and fail the whole page, empty or
 * not. The blueprint declares the fields, unlike a fixture without them, which
 * never reaches this path.
 *
 * The front end reads the same field through `augment()`, which wrapped the collection as one list item and
 * failed in `array_flip()` (UAMS-Web/aether-fieldtypes#364).
 *
 * @command vendor/bin/pest tests/Integration/Fieldtypes/EntriesComputedValueTest.php
 */

/**
 * Save a published `vessels` entry.
 *
 * @param  array<string, mixed>  $data
 */
function saveVessel(string $id, array $data = []): EntryItem
{
    /** @var EntryItem $entry */
    $entry = Entry::make();
    $entry->collection('vessels');
    $entry->locale('default');
    $entry->blueprint('vessel');
    $entry->id($id);
    $entry->slug($id);
    $entry->data(['title' => ucfirst($id), ...$data]);
    $entry->saveQuietly();

    return $entry;
}

/**
 * Request an entry's edit page as a super user.
 *
 * @return TestResponse<Response>
 */
function getVesselEditPage(string $id): TestResponse
{
    return test()->get(mustBeString(cp_route('collections.entries.edit', ['vessels', $id]), 'the edit page URL'));
}

beforeEach(function (): void {
    $this->withoutMiddleware(PreventRequestForgery::class);
    $this->withoutVite();

    $vessels = CollectionFacade::make('vessels');
    $vessels->title('Vessels');
    $vessels->sites(['default']);
    $vessels->routes('/vessels/{slug}');
    $vessels->save();

    $blueprint = Blueprint::makeFromFields([
        'title' => ['type' => 'text'],
        'escorts' => ['type' => 'entries', 'collections' => ['vessels'], 'visibility' => 'computed'],
        'flagship' => ['type' => 'entries', 'collections' => ['vessels'], 'max_items' => 1, 'visibility' => 'computed'],
    ]);
    $blueprint->setHandle('vessel');
    $blueprint->setNamespace('collections.vessels');
    $blueprint->save();

    CollectionFacade::computed('vessels', 'escorts', fn (EntryItem $entry): EntryCollection => EntryCollection::make(
        $entry->id() === 'enterprise' ? [Entry::find('reliant')] : []
    ));
    CollectionFacade::computed('vessels', 'flagship', fn (EntryItem $entry): EntryCollection => EntryCollection::make(
        $entry->id() === 'reliant' ? [Entry::find('enterprise')] : []
    ));

    // Statamic memoizes a collection's computed callbacks in Blink on first read, and Blink outlives a test, so
    // drop what an earlier test memoized before this one's callbacks are read
    Blink::flush();

    saveVessel('enterprise');
    saveVessel('reliant');

    $user = mustBe(Statamic\Auth\File\User::class, User::make(), 'the test user');
    $user->id('kirk');
    $user->email('kirk@enterprise.test');
    $user->makeSuper();
    $user->save();

    test()->actingAs($user);
});

it('opens an edit page whose computed entries fields hold entries or nothing', function (string $id): void {
    getVesselEditPage($id)->assertOk();
})->with(['holding an entry' => 'enterprise', 'holding nothing' => 'reliant']);

it('offers a computed collection to the Control Panel as entry ids', function (): void {
    /** @var EntryItem $enterprise */
    $enterprise = Entry::find('enterprise');

    /** @var BlueprintItem $blueprint */
    $blueprint = $enterprise->blueprint();
    $field = mustBe(Field::class, $blueprint->field('escorts'), 'the escorts field');
    $field->setValue($enterprise->value('escorts'));

    /** @var Field $processed */
    $processed = $field->preProcess();
    $fieldtype = mustBe(Entries::class, $processed->fieldtype(), 'the escorts fieldtype');

    /** @var array<int, string> $ids */
    $ids = $processed->value();

    expect($ids)->toBe(['reliant'])
        ->and(data_get($fieldtype->getItemData($ids), '*.title'))->toBe(['Reliant']);
});

it('keeps stored ids and an empty value as they were', function (mixed $stored, array $expected): void {
    expect((new Entries)->preProcess($stored))->toBe($expected);
})->with([
    'a list' => [['reliant', 'enterprise'], ['reliant', 'enterprise']],
    'one id' => ['reliant', ['reliant']],
    'nothing' => [null, []],
]);

it('lists the entries a computed field returns in a template', function (string $id, string $expected): void {
    /** @var EntryItem $entry */
    $entry = Entry::find($id);

    $rendered = (string) Antlers::parse('{{ escorts }}{{ title }};{{ /escorts }}', mustBeArray($entry->toAugmentedArray(), 'the augmented entry'));

    expect($rendered)->toBe($expected);
})->with([
    'holding an entry' => ['enterprise', 'Reliant;'],
    'holding nothing' => ['reliant', ''],
]);

it('DIAG antlers input', function (): void {
    /** @var EntryItem $entry */
    $entry = Entry::find('enterprise');
    $aug = mustBeArray($entry->toAugmentedArray(), 'the augmented entry');
    $raw = $aug['escorts'];
    $val = $raw instanceof Value ? $raw->value() : $raw;
    $query = $val instanceof StatusQueryBuilder ? $val : null;
    $info = [
        'raw' => get_debug_type($raw),
        'val' => get_debug_type($val),
        'get' => $query instanceof StatusQueryBuilder ? get_debug_type($query->get()).':'.mustBe(EntryCollection::class, $query->get(), 'the found entries')->count() : 'n/a',
        'first' => $query instanceof StatusQueryBuilder ? get_debug_type($query->first()) : 'n/a',
        'pair' => (string) Antlers::parse('{{ escorts }}{{ title }};{{ /escorts }}', $aug),
        'limit' => (string) Antlers::parse('{{ escorts limit="5" }}{{ title }};{{ /escorts }}', $aug),
        'collection' => (string) Antlers::parse('{{ collection:vessels }}{{ title }};{{ /collection:vessels }}', []),
        'version' => json_encode(config('statamic.antlers.version')),
        'array' => (string) Antlers::parse('{{ rows }}{{ title }};{{ /rows }}', ['rows' => [['title' => 'A'], ['title' => 'B']]]),
        'single' => (string) Antlers::parse('{{ escorts }}[{{ id }}]{{ /escorts }}', $aug),
        'count' => (string) Antlers::parse('{{ escorts | count }}', $aug),
    ];
    expect(json_encode($info))->toBe('diag');
});

it('augments a computed field that holds one entry or none', function (string $id, ?string $expected): void {
    /** @var EntryItem $entry */
    $entry = Entry::find($id);

    $flagship = mustBe(Value::class, $entry->augmentedValue('flagship'), 'the flagship value')->value();

    expect($flagship === null ? null : mustBe(EntryItem::class, $flagship, 'the flagship entry')->id())->toBe($expected);
})->with([
    'holding nothing' => ['enterprise', null],
    'holding an entry' => ['reliant', 'enterprise'],
]);

it('augments stored ids as it always did', function (): void {
    /** @var EntryItem $enterprise */
    $enterprise = Entry::find('enterprise');

    /** @var BlueprintItem $blueprint */
    $blueprint = $enterprise->blueprint();
    $field = mustBe(Field::class, $blueprint->field('escorts'), 'the escorts field');
    $fieldtype = mustBe(Entries::class, $field->fieldtype(), 'the escorts fieldtype');

    $query = mustBe(StatusQueryBuilder::class, $fieldtype->augment(['reliant', 'enterprise']), 'the augmented query');
    $found = mustBe(EntryCollection::class, $query->get(), 'the found entries');

    expect($found->map->id()->all())->toBe(['reliant', 'enterprise']);
});

it('writes no computed field to the content file when the entry saves', function (): void {
    $url = mustBeString(cp_route('collections.entries.update', ['vessels', 'enterprise']), 'the update URL');

    $this->patchJson($url, [
        'title' => 'Enterprise-A',
        'slug' => 'enterprise',
        'escorts' => ['reliant'],
        'flagship' => [],
    ])->assertOk();

    /** @var EntryItem $enterprise */
    $enterprise = Entry::find('enterprise');
    $contents = File::get(mustBeString($enterprise->path(), 'the entry path'));

    expect($contents)->toContain('Enterprise-A')
        ->not->toContain('escorts')
        ->not->toContain('flagship');
});
