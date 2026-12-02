<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Statamic\Assets\AssetContainer as StatamicAssetContainer;
use Statamic\Facades\AssetContainer;
use Statamic\Facades\Blueprint;
use UAMSWeb\Aether\Fieldtypes\Tests\Support\Doubles\AssetReferenceSweep;

/**
 * The Assets file type and size settings through Statamic's real validation
 * pipeline, against a file-backed container: core's asset-aware `MimetypesRule`,
 * `MimesRule`, `MinRule` and `MaxRule` read each SELECTED asset, so a selection
 * outside the configured types or sizes is rejected, and a selection inside both
 * passes (UAMS-Web/aether-fieldtypes#167).
 *
 * Revision read: `statamic/cms` v6.43.1 (`71387ae6a13659529b135d87b0c5b8eafe2ca7c0`),
 * `src/Fieldtypes/Assets/{MimetypesRule,MimesRule,MinRule,MaxRule,SizeBasedRule}.php`
 * in the installed copy. The size rules compare `Asset::size() / 1024` with their
 * parameter, so the fieldtype passes decimal megabytes as exact KiB.
 *
 * @command  vendor/bin/pest tests/Integration/Fieldtypes/AssetsCoreRulesTest.php
 */
const CORE_RULES_CONTAINER = 'core_rules_probe';
const CORE_RULES_DISK = 'core_rules_probe_disk';

/**
 * The error messages for one selected asset under an Assets field with this config.
 *
 * @param  array<string, mixed>  $config
 * @return array<int, string>
 */
function coreRulesErrors(array $config, string $basename): array
{
    $blueprint = Blueprint::makeFromFields([
        'attachment' => array_merge(['type' => 'assets', 'container' => CORE_RULES_CONTAINER], $config),
    ]);

    /** @var Statamic\Fields\Validator $validator */
    $validator = $blueprint->fields()->validator();
    /** @var array<array-key, mixed> $rules */
    $rules = $validator->rules();

    /** @var array<int, string> $messages */
    $messages = Validator::make(['attachment' => [CORE_RULES_CONTAINER.'::'.$basename]], $rules)->errors()->get('attachment');

    return $messages;
}

beforeEach(function (): void {
    Storage::fake(CORE_RULES_DISK, ['root' => storage_path('framework/testing/disks/'.CORE_RULES_DISK.'-'.uniqid())]);
    /** @var StatamicAssetContainer $container */
    $container = AssetContainer::make(CORE_RULES_CONTAINER);
    /** @var StatamicAssetContainer $container */
    $container = $container->disk(CORE_RULES_DISK);
    /** @var StatamicAssetContainer $container */
    $container = $container->title('Core Rules Probe');
    $container->save();

    $image = imagecreatetruecolor(4, 4);
    ob_start();
    imagepng($image);
    $png = (string) ob_get_clean();
    imagedestroy($image);

    // A PNG, a PDF, and two plain text files of 500 and 4,000 bytes.
    Storage::disk(CORE_RULES_DISK)->put('photo.png', $png);
    Storage::disk(CORE_RULES_DISK)->put('report.pdf', "%PDF-1.4\n%%EOF\n");
    Storage::disk(CORE_RULES_DISK)->put('small.txt', str_repeat('a ', 250));
    Storage::disk(CORE_RULES_DISK)->put('big.txt', str_repeat('a ', 2000));

    /** @var StatamicAssetContainer $container */
    $container = AssetContainer::find(CORE_RULES_CONTAINER);
    foreach (['photo.png', 'report.pdf', 'small.txt', 'big.txt'] as $basename) {
        $container->makeAsset($basename)->save();
    }
});

afterEach(function (): void {
    $container = AssetContainer::find(CORE_RULES_CONTAINER);

    if ($container instanceof StatamicAssetContainer) {
        AssetReferenceSweep::withoutSweep(function () use ($container): void {
            foreach (['photo.png', 'report.pdf', 'small.txt', 'big.txt'] as $basename) {
                $container->asset($basename)?->delete();
            }

            $container->delete();
        });
    }
});

it('rejects a selection outside the listed MIME types and passes one inside them', function (): void {
    $config = ['file_type_restrictions' => 'mime_types', 'mime_types' => ['image/png']];

    expect(coreRulesErrors($config, 'report.pdf'))->toHaveCount(1)
        ->and(coreRulesErrors($config, 'photo.png'))->toBe([]);
});

it('rejects a selection outside the listed categories and passes one inside them', function (): void {
    $config = ['file_type_restrictions' => 'mime_categories', 'mime_categories' => ['image']];

    expect(coreRulesErrors($config, 'report.pdf'))->not->toBe([])
        ->and(coreRulesErrors($config, 'small.txt'))->not->toBe([])
        ->and(coreRulesErrors($config, 'photo.png'))->toBe([]);
});

it('rejects a selection over the maximum size and passes one under it', function (): void {
    // 0.002 MB is 2,000 bytes
    $config = ['max_file_size' => 0.002];

    expect(coreRulesErrors($config, 'big.txt'))->toHaveCount(1)
        ->and(coreRulesErrors($config, 'small.txt'))->toBe([]);
});

it('rejects a selection under the minimum size and passes one over it', function (): void {
    // 0.001 MB is 1,000 bytes
    $config = ['min_file_size' => 0.001];

    expect(coreRulesErrors($config, 'small.txt'))->toHaveCount(1)
        ->and(coreRulesErrors($config, 'big.txt'))->toBe([]);
});

it('measures the bounds in decimal megabytes, not in 1,024-byte units', function (): void {
    // The file is 4,000 bytes. 0.00395 MB is 3,950 bytes, so it is over; reading
    // each "1,000 KB per MB" as KiB would allow 4,044.8 bytes and wrongly pass it.
    // 0.00405 MB is 4,050 bytes, so it is inside.
    expect(coreRulesErrors(['max_file_size' => 0.00405], 'big.txt'))->toBe([])
        ->and(coreRulesErrors(['max_file_size' => 0.00395], 'big.txt'))->toHaveCount(1);
});

it('passes a selection that is inside both the type and the size limits', function (): void {
    $config = [
        'file_type_restrictions' => 'mime_types',
        'mime_types' => ['text/plain'],
        'min_file_size' => 0.001,
        'max_file_size' => 0.01,
    ];

    expect(coreRulesErrors($config, 'big.txt'))->toBe([]);
});

it('rejects a selection that is inside the type limit but outside the size limit', function (): void {
    $config = [
        'file_type_restrictions' => 'mime_types',
        'mime_types' => ['text/plain'],
        'max_file_size' => 0.002,
    ];

    expect(coreRulesErrors($config, 'big.txt'))->toHaveCount(1);
});

it('applies no type or size rule to an unrestricted field', function (): void {
    expect(coreRulesErrors([], 'report.pdf'))->toBe([])
        ->and(coreRulesErrors([], 'big.txt'))->toBe([]);
});
