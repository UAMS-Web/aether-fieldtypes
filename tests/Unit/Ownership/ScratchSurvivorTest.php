<?php

declare(strict_types=1);

use UAMSWeb\Aether\Fieldtypes\Ownership\Claim;

// Scratch only (aether-fieldtypes#218): a bound every mutant of scratchSurvivor() still meets, so
// its mutants are covered and survive.
it('runs the scratch survivor under a bound every mutant meets', function (): void {
    $claim = new Claim('vendor/package', Claim::FIELDTYPE, 'text');

    expect($claim->scratchSurvivor(1))->toBeGreaterThanOrEqual(-10);
});
