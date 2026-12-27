<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Statamic\Facades\Antlers;

/**
 * Tests the public-form replicator template, in particular `visibility: read_only`
 * (UAMS-Web/aether-fieldtypes#369): a read-only replicator shows its sets and offers no way to add or remove
 * one or to switch one on or off, and still posts each set's state as it was.
 *
 * @command vendor/bin/pest tests/Integration/Forms/FormsFieldsReplicatorTest.php
 */

/**
 * Render the replicator form template against a hand-built context of two sets, one of them switched off.
 *
 * @param  array<string, mixed>  $overrides
 */
function renderReplicatorField(array $overrides = []): string
{
    $contact = ['type' => 'contact', 'display' => 'Contact', 'set_values' => '{}', 'fields' => []];

    return (string) Antlers::parse(
        File::get(__DIR__.'/../../../resources/views/forms/fields/replicator.antlers.html'),
        [
            'handle' => 'contacts',
            'id' => 'form-contacts',
            'replicator_min_sets' => 0,
            'replicator_index_token' => 'REPLICATORSETINDEX',
            'replicator_rows' => [
                [...$contact, 'index' => 0, 'enabled' => true],
                [...$contact, 'index' => 1, 'enabled' => false],
            ],
            'replicator_set_templates' => [$contact],
            ...$overrides,
        ],
        true,
    );
}

it('shows the sets of a read-only replicator with no way to add, remove or switch one', function (): void {
    $out = renderReplicatorField(['visibility' => 'read_only']);

    expect($out)->toContain('data-replicator-set')
        ->and($out)->not->toContain('data-replicator-add')
        ->and($out)->not->toContain('data-replicator-remove')
        ->and($out)->not->toContain('data-replicator-template')
        ->and($out)->toContain('disabled');
});

it('posts each set of a read-only replicator as enabled or not as it was', function (): void {
    $out = renderReplicatorField(['visibility' => 'read_only']);

    // The paired hidden 0 would switch an enabled set off when a disabled checkbox posts nothing
    expect($out)->toContain('name="contacts[0][enabled]" value="1"')
        ->and($out)->toContain('name="contacts[1][enabled]" value="0"')
        ->and($out)->not->toContain('type="checkbox" name=');
});

it('renders the add and remove controls and the blank set templates as before when visibility is visible or unset', function (?string $visibility): void {
    $out = renderReplicatorField($visibility === null ? [] : ['visibility' => $visibility]);

    expect($out)->toContain('data-replicator-add-type="contact"')
        ->and($out)->toContain('data-replicator-remove')
        ->and($out)->toContain('data-replicator-template="contact"')
        ->and($out)->toContain('type="checkbox" name="contacts[0][enabled]" value="1" checked')
        ->and($out)->toContain('name="contacts[1][enabled]" value="0"');
})->with(['unset' => [null], 'visible' => ['visible']]);
