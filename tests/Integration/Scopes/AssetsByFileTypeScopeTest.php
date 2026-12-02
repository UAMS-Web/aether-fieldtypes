<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Statamic\Assets\Asset;
use Statamic\Assets\AssetContainer as StatamicAssetContainer;
use Statamic\Assets\QueryBuilder;
use Statamic\Facades\AssetContainer;
use Statamic\Facades\Scope;
use UAMSWeb\Aether\Fieldtypes\Scopes\AssetsByFileType;
use UAMSWeb\Aether\Fieldtypes\Tests\Support\Doubles\AssetReferenceSweep;

/**
 * The `assets_by_file_type` scope against a real asset container: an asset whose
 * MIME type is allowed stays in the browser query, one whose type is not is
 * dropped, and a handle the scope cannot read leaves the query alone.
 *
 * @covers \UAMSWeb\Aether\Fieldtypes\Scopes\AssetsByFileType
 *
 * @command  vendor/bin/pest tests/Integration/Scopes/AssetsByFileTypeScopeTest.php
 */
const FILE_TYPE_CONTAINER = 'file_type_probe';
const FILE_TYPE_DISK = 'file_type_probe_disk';

/**
 * The basenames of the container's assets that survive the scope for these handles.
 *
 * @param  list<string>  $queryScopes  Encoded handles, as the asset browser forwards them.
 * @return list<string>
 */
function fileTypeScopeSurvivors(array $queryScopes): array
{
    /** @var StatamicAssetContainer $container */
    $container = AssetContainer::find(FILE_TYPE_CONTAINER);
    /** @var QueryBuilder $query */
    $query = $container->queryAssets();

    (new AssetsByFileType)->apply($query, ['queryScopes' => $queryScopes]);

    /** @var Collection<int, Asset> $assets */
    $assets = $query->get();

    /** @var list<string> $basenames */
    $basenames = $assets->map(fn (Asset $asset): string => $asset->basename())->sort()->values()->all();

    return $basenames;
}

beforeEach(function (): void {
    Storage::fake(FILE_TYPE_DISK, ['root' => storage_path('framework/testing/disks/'.FILE_TYPE_DISK.'-'.uniqid())]);
    /** @var StatamicAssetContainer $container */
    $container = AssetContainer::make(FILE_TYPE_CONTAINER);
    /** @var StatamicAssetContainer $container */
    $container = $container->disk(FILE_TYPE_DISK);
    /** @var StatamicAssetContainer $container */
    $container = $container->title('File Type Probe');
    $container->save();

    $image = imagecreatetruecolor(4, 4);
    ob_start();
    imagepng($image);
    $png = (string) ob_get_clean();
    imagedestroy($image);

    Storage::disk(FILE_TYPE_DISK)->put('photo.png', $png);
    Storage::disk(FILE_TYPE_DISK)->put('report.pdf', "%PDF-1.4\n%%EOF\n");
    Storage::disk(FILE_TYPE_DISK)->put('notes.txt', "plain text notes\n");

    /** @var StatamicAssetContainer $container */
    $container = AssetContainer::find(FILE_TYPE_CONTAINER);
    $container->makeAsset('photo.png')->save();
    $container->makeAsset('report.pdf')->save();
    $container->makeAsset('notes.txt')->save();
});

afterEach(function (): void {
    $container = AssetContainer::find(FILE_TYPE_CONTAINER);

    if ($container instanceof StatamicAssetContainer) {
        AssetReferenceSweep::withoutSweep(function () use ($container): void {
            foreach (['photo.png', 'report.pdf', 'notes.txt'] as $basename) {
                $container->asset($basename)?->delete();
            }

            $container->delete();
        });
    }
});

it('resolves from the handle the Assets fieldtype advertises', function (): void {
    expect(Scope::find('assets_by_file_type'))->toBeInstanceOf(AssetsByFileType::class);
});

it('keeps only the assets of an allowed category', function (): void {
    expect(fileTypeScopeSurvivors(['assets_by_file_type', 'assets_by_file_type_image']))->toBe(['photo.png']);
});

it('keeps only the assets of an allowed MIME type', function (): void {
    expect(fileTypeScopeSurvivors(['assets_by_file_type', 'assets_by_file_type_application_pdf']))->toBe(['report.pdf']);
});

it('keeps an asset that matches any encoded category or MIME type', function (): void {
    expect(fileTypeScopeSurvivors([
        'assets_by_file_type',
        'assets_by_file_type_image',
        'assets_by_file_type_application_pdf',
    ]))->toBe(['photo.png', 'report.pdf']);
});

it('drops every asset when none has an allowed type', function (): void {
    expect(fileTypeScopeSurvivors(['assets_by_file_type', 'assets_by_file_type_audio']))->toBe([]);
});

it('leaves the query alone when no usable type is encoded', function (array $queryScopes): void {
    /** @var list<string> $queryScopes */
    expect(fileTypeScopeSurvivors($queryScopes))->toBe(['notes.txt', 'photo.png', 'report.pdf']);
})->with([
    'no handles' => [[]],
    'only the base handle' => [['assets_by_file_type']],
    'an unknown suffix' => [['assets_by_file_type_not_a_mime_type']],
    'an unrelated handle' => [['assets_by_file_size_max_1000']],
]);
