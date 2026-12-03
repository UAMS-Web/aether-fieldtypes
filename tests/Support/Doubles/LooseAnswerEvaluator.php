<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Fieldtypes\Tests\Support\Doubles;

/**
 * A condition evaluator whose passes() answers with a value that is not a boolean.
 */
final class LooseAnswerEvaluator
{
    /**
     * The answer passes() gives.
     */
    public static mixed $answer = 1;

    /**
     * Answer with the configured value, whatever the conditions.
     */
    public function passes(): mixed
    {
        return self::$answer;
    }
}
