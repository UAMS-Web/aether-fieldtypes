<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Fieldtypes\Tests\Support\Doubles;

use UAMSWeb\Aether\Fieldtypes\Rules\FieldRequiredHelper;

/**
 * A required check whose evaluator answers with a value that is not a boolean.
 */
final class FieldRequiredHelperWithLooseEvaluator extends FieldRequiredHelper
{
    protected const string CONDITION_EVALUATOR = LooseAnswerEvaluator::class;
}
