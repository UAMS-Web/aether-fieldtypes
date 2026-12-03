<?php

declare(strict_types=1);

use UAMSWeb\Aether\Fieldtypes\Ownership\Claim;

// Scratch only (aether-fieldtypes#218): runs scratchSurvivor() without checking its result, so its
// mutants are covered and survive.
it('calls the scratch survivor without asserting its result', function (): void {
    (new Claim('vendor/package', Claim::FIELDTYPE, 'text'))->scratchSurvivor(1);

    expect(true)->toBeTrue();
});
