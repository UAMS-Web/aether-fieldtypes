<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Fieldtypes\Rules;

use Closure;
use Illuminate\Support\Facades\Log;

/**
 * Validation rule that requires the whole value to match a configured `pattern`.
 *
 * The `pattern` option of the input fieldtypes is an HTML `pattern` attribute, which
 * browsers anchor to the full value. This rule gives the server the same meaning: the
 * pattern is wrapped as `^(?:...)$` (with `\z`-strict end anchoring through the `D`
 * modifier), so an unanchored pattern such as `[a-z]+` still has to match the entire
 * value and cannot be satisfied by a substring.
 *
 * An invalid pattern never passes silently. When the pattern cannot be compiled, the
 * rule fails validation with a message that says the field's pattern is invalid, and
 * logs the field and the pattern error, so a mistyped pattern is found by whoever
 * configures the field instead of silently accepting every value.
 */
class FullMatchPattern extends BaseValidationRule
{
    /**
     * @param  string  $pattern  The configured pattern, without delimiters
     */
    public function __construct(
        private readonly string $pattern
    ) {}

    /**
     * The full-match regular expression this rule compiles, with its delimiters and
     * modifiers.
     *
     * The `~` delimiter is escaped wherever the pattern uses it unescaped, and an
     * escaped character (`\~`, `\\`) is passed through as a pair.
     */
    public function expression(): string
    {
        // Escape the delimiter, passing each backslash escape through as a pair.
        // The callback pattern is a constant that always compiles, so the call never returns null
        // and the cast only narrows string|null for static analysis.
        // @pest-mutate-ignore: RemoveStringCast
        $escaped = (string) \preg_replace_callback(
            '/\\\\.|~/s',
            static fn (array $match): string => $match[0] === '~' ? '\~' : $match[0],
            $this->pattern
        );

        return '~^(?:'.$escaped.')$~Du';
    }

    /**
     * Validate that the whole value matches the pattern.
     *
     * @param  string  $attribute  The name of the field being validated
     * @param  string  $value  The prepared string value to validate
     * @param  Closure  $fail  The closure to call if validation fails
     */
    protected function validateValue(
        string $attribute,
        string $value,
        Closure $fail
    ): void {
        // Match the value, capturing a compile error instead of letting it warn
        $result = @\preg_match(
            $this->expression(),
            $value
        );

        // A value that is not valid UTF-8 cannot match a pattern in full
        if ($result === false && \preg_last_error() === PREG_BAD_UTF8_ERROR) {
            $fail(__('aether-fieldtypes::validation.pattern_mismatch'));

            return;
        }

        // An invalid pattern fails the field and is logged, so it cannot pass silently
        if ($result === false) {
            Log::error(
                'FullMatchPattern: the configured pattern is not a valid regular expression',
                [
                    'attribute' => $attribute,
                    'pattern' => $this->pattern,
                    'error' => \preg_last_error_msg(),
                ]
            );

            $fail(__('aether-fieldtypes::validation.pattern_invalid'));

            return;
        }

        // A value that does not match the pattern in full fails validation
        if ($result === 0) {
            $fail(__('aether-fieldtypes::validation.pattern_mismatch'));
        }
    }
}
