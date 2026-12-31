<?php

declare(strict_types=1);

use Statamic\Entries\Entry as EntryItem;
use Statamic\Entries\EntryCollection;
use Statamic\Facades\Blink;
use Statamic\Facades\Collection as CollectionFacade;
use Statamic\Facades\Entry;
use Statamic\Facades\Stache;
use Statamic\Fields\Field;
use Statamic\Query\StatusQueryBuilder;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Entries;

/**
 * What a template reads from an `entries` field that holds nothing, and that a field with entries is unchanged
 * (UAMS-Web/aether-fieldtypes#416).
 *
 * @command vendor/bin/pest tests/Integration/Fieldtypes/EntriesEmptyFieldTest.php
 */

/**
 * Save an entry of a collection.
 *
 * @param  string|null  $date  The date of an entry in a dated collection
 */
function saveShip(string $collection, string $id, bool $published = true, ?string $date = null): void
{
    /** @var EntryItem $entry */
    $entry = Entry::make();
    $entry->collection($collection);
    $entry->locale('default');
    $entry->id($id);
    $entry->slug($id);
    $entry->published($published);
    $entry->data(['title' => ucfirst($id)]);

    if ($date !== null) {
        $entry->date($date);
    }

    $entry->saveQuietly();
}

/**
 * The value a template gets from an `entries` field.
 *
 * @param  array<string, mixed>  $config
 */
function augmentShips(mixed $stored, array $config = ['collections' => ['ships']]): mixed
{
    $field = new Field('escorts', ['type' => 'entries', ...$config]);

    return mustBe(Entries::class, $field->fieldtype(), 'the escorts fieldtype')->augment($stored);
}

/**
 * The ids a query finds, in order.
 *
 * @return array<int|string, mixed>
 */
function foundShips(mixed $query): array
{
    $found = mustBe(StatusQueryBuilder::class, $query, 'the augmented query')->get();

    return mustBe(EntryCollection::class, $found, 'the found entries')->map->id()->all();
}

/**
 * Call a method that the query passes on, as a template's parameters do.
 */
function askShips(mixed $query, string $method, mixed ...$arguments): mixed
{
    return mustBe(StatusQueryBuilder::class, $query, 'the augmented query')->__call($method, $arguments);
}

/**
 * Whether Statamic has built an index of a collection since the Stache was cleared.
 */
function hasShipIndex(string $collection, string $index): bool
{
    return Stache::cacheStore()->get("stache::indexes::entries::{$collection}::{$index}") !== null;
}

beforeEach(function (): void {
    foreach (['shuttles', 'ships'] as $handle) {
        $collection = CollectionFacade::make($handle);
        $collection->sites(['default']);
        $collection->save();
    }

    $missions = CollectionFacade::make('missions');
    $missions->sites(['default']);
    $missions->dated(true);
    $missions->futureDateBehavior('private');
    $missions->pastDateBehavior('public');
    $missions->save();

    $leaves = CollectionFacade::make('leaves');
    $leaves->sites(['default']);
    $leaves->dated(true);
    $leaves->futureDateBehavior('public');
    $leaves->pastDateBehavior('private');
    $leaves->save();

    saveShip('ships', 'enterprise');
    saveShip('ships', 'reliant');
    saveShip('ships', 'excelsior', published: false);
    saveShip('shuttles', 'columbus');
    saveShip('missions', 'visited', date: '2020-01-01');
    saveShip('missions', 'scheduled', date: '2999-01-01');
    saveShip('leaves', 'upcoming', date: '2999-01-01');
    saveShip('leaves', 'expired', date: '2020-01-01');

    Stache::clear();
    Blink::flush();
});

it('finds nothing for an empty field', function (mixed $stored): void {
    expect(foundShips(augmentShips($stored)))->toBe([])
        ->and(askShips(augmentShips($stored), 'count'))->toBe(0);
})->with([
    'no value' => [null],
    'an empty list' => [[]],
    'an empty computed collection' => fn (): EntryCollection => new EntryCollection,
]);

it('reads no other collection for an empty field', function (): void {
    foundShips(augmentShips([]));

    expect(hasShipIndex('ships', 'published'))->toBeTrue()
        ->and(hasShipIndex('shuttles', 'published'))->toBeFalse()
        ->and(hasShipIndex('shuttles', 'id'))->toBeFalse();
});

it('lets a template add conditions to an empty field', function (): void {
    $other = askShips(augmentShips([]), 'where', 'collection', 'shuttles');
    $anyStatus = mustBe(StatusQueryBuilder::class, augmentShips([]), 'the augmented query')->whereAnyStatus();
    $draft = askShips(augmentShips([]), 'whereStatus', 'draft');

    expect(foundShips(askShips($other, 'where', 'title', 'Columbus')))->toBe([])
        ->and(foundShips($anyStatus))->toBe([])
        ->and(foundShips($draft))->toBe([]);
});

it('uses the first configured collection that exists', function (): void {
    foundShips(augmentShips([], ['collections' => ['deleted', 'shuttles', 'ships']]));

    expect(hasShipIndex('shuttles', 'published'))->toBeTrue()
        ->and(hasShipIndex('ships', 'published'))->toBeFalse();
});

it('finds nothing when no collection is configured, or none of them exists', function (?array $collections): void {
    expect(foundShips(augmentShips([], ['collections' => $collections])))->toBe([]);
})->with([
    'none configured' => [null],
    'none exists' => [['deleted']],
]);

it('gives no entry for an empty field of one item', function (mixed $stored): void {
    expect(augmentShips($stored, ['collections' => ['ships'], 'max_items' => 1]))->toBeNull();
})->with(['no value' => [null], 'an empty list' => [[]]]);

it('gives the entry of a field of one item', function (): void {
    $entry = augmentShips('reliant', ['collections' => ['ships'], 'max_items' => 1]);

    expect(mustBe(EntryItem::class, $entry, 'the one entry')->id())->toBe('reliant');
});

it('shows the published entries of a filled field in their stored order', function (): void {
    $stored = [
        'reliant', 'excelsior', 'columbus', 'scheduled', 'visited', 'expired', 'upcoming', 'deleted', 'enterprise',
    ];

    // The shuttles, missions and leaves are not configured, as after a collection is removed from the setting
    expect(foundShips(augmentShips($stored)))->toBe(['reliant', 'columbus', 'visited', 'upcoming', 'enterprise']);
});
