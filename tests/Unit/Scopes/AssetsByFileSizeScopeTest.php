<?php

declare(strict_types=1);

use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use Statamic\Assets\QueryBuilder;
use UAMSWeb\Aether\Fieldtypes\Scopes\AssetsByFileSize;

uses(MockeryPHPUnitIntegration::class);

/**
 * @covers \UAMSWeb\Aether\Fieldtypes\Scopes\AssetsByFileSize
 *
 * @command  vendor/bin/pest tests/Unit/Scopes/AssetsByFileSizeScopeTest.php
 */
it('apply skips when no encoded handles', function (): void {
    $scope = new AssetsByFileSize;
    /** @var QueryBuilder&MockInterface $query */
    $query = Mockery::mock(QueryBuilder::class);
    $query->shouldReceive('where')->never();

    $scope->apply(
        $query,
        [
            'queryScopes' => [],
        ]
    );
});

it('apply skips when the base handle carries no bound', function (): void {
    $scope = new AssetsByFileSize;
    /** @var QueryBuilder&MockInterface $query */
    $query = Mockery::mock(QueryBuilder::class);
    $query->shouldReceive('where')->never();

    $scope->apply(
        $query,
        [
            'queryScopes' => [
                'assets_by_file_size',
            ],
        ]
    );
});

it('apply adds only a lower bound for a min handle', function (): void {
    $scope = new AssetsByFileSize;
    /** @var QueryBuilder&MockInterface $query */
    $query = Mockery::mock(QueryBuilder::class);
    $query->shouldReceive('where')
        ->once()
        ->with('size', '>=', 1_000_000)
        ->andReturnSelf();

    $scope->apply(
        $query,
        [
            'queryScopes' => [
                'assets_by_file_size_min_1000000',
            ],
        ]
    );
});

it('apply adds only an upper bound for a max handle', function (): void {
    $scope = new AssetsByFileSize;
    /** @var QueryBuilder&MockInterface $query */
    $query = Mockery::mock(QueryBuilder::class);
    $query->shouldReceive('where')
        ->once()
        ->with('size', '<=', 10_000_000)
        ->andReturnSelf();

    $scope->apply(
        $query,
        [
            'queryScopes' => [
                'assets_by_file_size_max_10000000',
            ],
        ]
    );
});

it('apply adds both bounds for a min and max handle', function (): void {
    $scope = new AssetsByFileSize;
    /** @var QueryBuilder&MockInterface $query */
    $query = Mockery::mock(QueryBuilder::class);
    $query->shouldReceive('where')->once()->with('size', '>=', 1_000_000)->andReturnSelf();
    $query->shouldReceive('where')->once()->with('size', '<=', 10_000_000)->andReturnSelf();

    $scope->apply(
        $query,
        [
            'queryScopes' => [
                'assets_by_file_size_min_1000000',
                'assets_by_file_size_max_10000000',
            ],
        ]
    );
});

it('apply keeps the tightest bound when a bound is encoded twice', function (): void {
    $scope = new AssetsByFileSize;
    /** @var QueryBuilder&MockInterface $query */
    $query = Mockery::mock(QueryBuilder::class);
    // Largest min and smallest max win, so two fields' scopes never widen each other.
    $query->shouldReceive('where')->once()->with('size', '>=', 2_000_000)->andReturnSelf();
    $query->shouldReceive('where')->once()->with('size', '<=', 5_000_000)->andReturnSelf();

    $scope->apply(
        $query,
        [
            'queryScopes' => [
                'assets_by_file_size_min_1000000',
                'assets_by_file_size_min_2000000',
                'assets_by_file_size_max_10000000',
                'assets_by_file_size_max_5000000',
            ],
        ]
    );
});

it('apply ignores a non-digit byte fragment', function (): void {
    $scope = new AssetsByFileSize;
    /** @var QueryBuilder&MockInterface $query */
    $query = Mockery::mock(QueryBuilder::class);
    $query->shouldReceive('where')->never();

    $scope->apply(
        $query,
        [
            'queryScopes' => [
                'assets_by_file_size_min_1.5',
                'assets_by_file_size_max_abc',
                'assets_by_file_size_min_',
            ],
        ]
    );
});

it('apply ignores an overflowing byte fragment instead of saturating to PHP_INT_MAX', function (): void {
    $scope = new AssetsByFileSize;
    /** @var QueryBuilder&MockInterface $query */
    $query = Mockery::mock(QueryBuilder::class);
    // A digit run longer than PHP_INT_MAX must be rejected (no bound), not cast to
    // a clamped PHP_INT_MAX which would apply a wrong filter.
    $query->shouldReceive('where')->never();

    $scope->apply(
        $query,
        [
            'queryScopes' => [
                'assets_by_file_size_min_999999999999999999999999999',
            ],
        ]
    );
});

it('apply ignores handles for a different scope prefix', function (): void {
    $scope = new AssetsByFileSize;
    /** @var QueryBuilder&MockInterface $query */
    $query = Mockery::mock(QueryBuilder::class);
    $query->shouldReceive('where')->never();

    $scope->apply(
        $query,
        [
            'queryScopes' => [
                'assets_by_file_type_image_jpeg',
            ],
        ]
    );
});

it('applies exactly the bounds the handles encode', function (mixed $queryScopes, array $expected): void {
    $calls = [];
    /** @var QueryBuilder&MockInterface $query */
    $query = Mockery::mock(QueryBuilder::class);
    $query->shouldReceive('where')->andReturnUsing(function (mixed ...$arguments) use (&$calls, $query): QueryBuilder {
        $calls[] = $arguments;

        return $query;
    });

    (new AssetsByFileSize)->apply($query, ['queryScopes' => $queryScopes]);

    expect($calls)->toBe($expected);
})->with([
    'a minimum' => [['assets_by_file_size_min_1000000'], [['size', '>=', 1_000_000]]],
    'a maximum' => [['assets_by_file_size_max_10000000'], [['size', '<=', 10_000_000]]],
    'a larger minimum first' => [['assets_by_file_size_min_2000000', 'assets_by_file_size_min_1000000'], [['size', '>=', 2_000_000]]],
    'a smaller maximum first' => [['assets_by_file_size_max_5000000', 'assets_by_file_size_max_10000000'], [['size', '<=', 5_000_000]]],
    'a bound after an unusable one' => [['assets_by_file_size_min_abc', 'assets_by_file_size_min_7'], [['size', '>=', 7]]],
    'a bound after another scope' => [['assets_by_file_type_image', 'assets_by_file_size_min_7'], [['size', '>=', 7]]],
    'a bound after a value that is not a string' => [[5, 'assets_by_file_size_max_7'], [['size', '<=', 7]]],
    'a bound after the bare prefix' => [['assets_by_file_size_', 'assets_by_file_size_max_7'], [['size', '<=', 7]]],
    'an upper-case marker' => [['assets_by_file_size_MIN_7'], [['size', '>=', 7]]],
    'one handle as a string' => ['assets_by_file_size_min_7', [['size', '>=', 7]]],
    'a 19-digit bound below the largest integer' => [['assets_by_file_size_max_1000000000000000000'], [['size', '<=', 1_000_000_000_000_000_000]]],
    'the largest integer' => [['assets_by_file_size_max_9223372036854775807'], [['size', '<=', PHP_INT_MAX]]],
    'a 19-digit bound past the largest integer' => [['assets_by_file_size_max_9223372036854775808'], []],
    'a bound with a sign' => [['assets_by_file_size_max_-5'], []],
]);
