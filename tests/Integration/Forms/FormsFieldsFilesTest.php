<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Statamic\Facades\Antlers;
use Statamic\Fields\Field;
use UAMSWeb\Aether\Fieldtypes\Fieldtypes\Assets;

/**
 * Render tests for the public-form file input (resources/views/forms/fields/files.antlers.html,
 * which assets.antlers.html renders). The scope is built the way Statamic's form renderer
 * builds it: the field config plus the fieldtype's extraRenderableFieldData(), which carries
 * the `accept` value getAcceptAttribute() builds from the configured types.
 *
 * @command  vendor/bin/pest tests/Integration/Forms/FormsFieldsFilesTest.php
 */

/**
 * Render a partial against the scope an Assets field with this config hands it.
 *
 * @param  array<array-key, mixed>  $config  Field config merged over the type handle and container
 */
function renderFileInput(string $partial, array $config): string
{
    // Bind the fieldtype to a field so extraRenderableFieldData() reads its config
    $field = new Field('upload', ['type' => 'assets', 'container' => 'images', 'max_files' => 1, ...$config]);
    $fieldtype = new Assets;
    $fieldtype->setField($field);

    return (string) Antlers::parse(
        File::get(__DIR__.'/../../../resources/views/forms/fields/'.$partial.'.antlers.html'),
        [
            ...$field->toArray(),
            'handle' => 'upload',
            'id' => 'form-upload',
            'visibility' => 'visible',
            'validate' => [],
            'error' => null,
            ...$fieldtype->extraRenderableFieldData(),
        ],
        true,
    );
}

it('renders an accept attribute built from the configured types', function (string $partial, array $config, string $accept): void {
    // Expect the file input to carry exactly the accept value the configured types build
    expect(renderFileInput($partial, $config))->toContain(' accept="'.$accept.'"');
})->with(['files', 'assets'])->with([
    'MIME types' => [['file_type_restrictions' => 'mime_types', 'mime_types' => ['application/pdf', 'image/png']], 'application/pdf,image/png'],
    'MIME categories' => [['file_type_restrictions' => 'mime_categories', 'mime_categories' => ['image', 'video']], 'image/*,video/*'],
]);

it('renders no accept attribute when the field restricts no types', function (string $partial, array $config): void {
    // Expect the file input to render, with no accept attribute on it
    $html = renderFileInput($partial, $config);

    expect($html)->toContain('type="file"')
        ->and($html)->not->toContain('accept=');
})->with(['files', 'assets'])->with([
    'no restriction set' => [[]],
    'all types allowed' => [['file_type_restrictions' => 'all']],
    'MIME types chosen, none listed' => [['file_type_restrictions' => 'mime_types', 'mime_types' => []]],
    'MIME categories chosen, none listed' => [['file_type_restrictions' => 'mime_categories', 'mime_categories' => []]],
]);
