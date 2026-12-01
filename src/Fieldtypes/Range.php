<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Fieldtypes\Fieldtypes;

use Statamic\Fieldtypes\Range as BaseRange;
use UAMSWeb\Aether\Fieldtypes\Traits\Input;

/**
 * General-purpose range (slider) fieldtype for blueprints and forms.
 *
 * Extends Statamic's Range fieldtype, which renders `<input type="range">` in the Control Panel only, and makes it
 * selectable in forms. The public form view renders through the shared default partial with the `range` input type.
 *
 * Validation: the value must be numeric, within `min` and `max`, and on the `step` counted from `min`.
 *
 * @see  Input
 * @see  BaseRange
 */
class Range extends BaseRange
{
    /**
     * Provides DRY, extensible config and preset logic for input-based fieldtypes.
     */
    use Input;

    /**
     * Indicates whether the fieldtype is selectable in form blueprints.
     *
     * @var bool Indicates whether the fieldtype is selectable in form blueprints
     */
    // A property default holds no executable line, so coverage reports it uncovered although
    // tests/Integration/Fieldtypes/RangeFieldtypeTest.php pins the value.
    // @pest-mutate-ignore: TrueToFalse
    protected $selectableInForms = true;

    /**
     * Return the name of the Vue component for this fieldtype.
     *
     * Statamic's own `range` component already renders the slider with `min`, `max` and `step`.
     *
     * @return string The name of the Vue component for this fieldtype
     */
    #[\Override]
    public function component(): string
    {
        return 'range';
    }

    /**
     * The icon for this fieldtype.
     *
     * @return string The icon name
     */
    #[\Override]
    public function icon(): string
    {
        /** @var string $icon */
        $icon = parent::icon();

        return $icon;
    }

    /**
     * Get the allowed autocomplete keys for this fieldtype.
     *
     * @return array<string> The allowed autocomplete keys for this fieldtype
     */
    protected function getAllowedAutocompleteKeys(): array
    {
        return [];
    }

    /**
     * Allows overriding config field attributes for the range fieldtype.
     *
     * @return array<string, array<string, mixed>> Config field attribute overrides keyed by config field handle
     */
    protected function getConfigFieldOverrides(): array
    {
        return [
            'input_type' => [
                'default' => 'range',
            ],
            'default' => [
                'type' => 'float',
            ],
            'max' => [
                'type' => 'float',
                'default' => 100,
            ],
            'min' => [
                'type' => 'float',
                'default' => 0,
            ],
            'step' => [
                'type' => 'float',
                'default' => 1,
            ],
        ];
    }

    /**
     * Get config fields that should be hidden (visibility: hidden) for this fieldtype.
     *
     * Hides the options that do not apply to a range input.
     *
     * @return array<string> Config fields that should be hidden for this fieldtype
     */
    protected function getHiddenConfigFields(): array
    {
        return [
            'accept',
            'accesskey',
            'alt',
            'anchor',
            'autocapitalize',
            'autocapitalize_setting',
            'autocomplete',
            'autocomplete_query',
            'autocorrect',
            'calculation_decimals',
            'calculation_type',
            'capture',
            'checked',
            'class',
            'contenteditable',
            'debounce',
            'default',
            'dir',
            'dirname',
            'draggable',
            'enterkeyhint',
            'exportparts',
            'focus',
            'form',
            'formaction',
            'formenctype',
            'formmethod',
            'formnovalidate',
            'formtarget',
            'height',
            'id',
            'inert',
            'input_mask',
            'input_mask_append_text',
            'input_mask_append_text_enabled',
            'input_mask_autofix',
            'input_mask_blocks',
            'input_mask_class',
            'input_mask_compiledMasks',
            'input_mask_currentMask',
            'input_mask_definitions',
            'input_mask_displayChar',
            'input_mask_eager',
            'input_mask_enum',
            'input_mask_exposeMask',
            'input_mask_from',
            'input_mask_lazy',
            'input_mask_mapToRadix',
            'input_mask_mask',
            'input_mask_mask_MaskedDynamic',
            'input_mask_mask_MaskedFunction',
            'input_mask_mask_MaskedPattern',
            'input_mask_mask_MaskedRegExp',
            'input_mask_max',
            'input_mask_maxLength',
            'input_mask_min',
            'input_mask_normalizeZeros',
            'input_mask_overwrite',
            'input_mask_padFractionalZeros',
            'input_mask_parent',
            'input_mask_pattern',
            'input_mask_placeholderChar',
            'input_mask_prepare_case',
            'input_mask_prepend_text',
            'input_mask_prepend_text_enabled',
            'input_mask_radix',
            'input_mask_repeat',
            'input_mask_scale',
            'input_mask_skipInvalid',
            'input_mask_store_unmasked',
            'input_mask_thousandsSeparator',
            'input_mask_to',
            'input_type',
            'inputmode',
            'is',
            'itemid',
            'itemprop',
            'itemref',
            'itemscope',
            'itemtype',
            'lang',
            'list',
            'maxlength',
            'minlength',
            'multiple',
            'name',
            'nonce',
            'part',
            'pattern',
            'placeholder',
            'popover',
            'popovertarget',
            'popovertargetaction',
            'role',
            'size',
            'slot',
            'spellcheck',
            'src',
            'style',
            'tabindex',
            'title',
            'transform_case',
            'translate',
            'virtualkeyboardpolicy',
            'width',
            'writingsuggestions',
        ];
    }

    /**
     * Store the submitted value as a number.
     *
     * The shared value pipeline returns the submitted value as entered, so the cast the base fieldtype applies is
     * restated here. An empty value stays null rather than becoming 0.
     *
     * @param  mixed  $data  The submitted value
     * @return mixed The value as a whole or decimal number, null when nothing was submitted, or a non-numeric value unchanged
     */
    #[\Override]
    public function process($data)
    {
        // Nothing submitted stays empty
        if ($data === null || $data === '') {
            return null;
        }

        // A value that is not a number is left for the numeric rule to refuse
        if (! \is_numeric($data)) {
            return $data;
        }

        // Whole numbers unless the bounds or the step are decimal, as the base fieldtype decides
        return $this->usesDecimals() ? (float) $data : (int) $data;
    }

    /**
     * Provide validation rules for field content validation.
     *
     * @return array<int, string|\Closure> Validation rules (Laravel format)
     */
    #[\Override]
    public function rules(): array
    {
        // The value must be a number
        $rules = ['numeric'];

        // Read the bounds and the step; the config schema supplies 0, 100 and 1 when a blueprint sets none
        $min = $this->config('min');
        $max = $this->config('max');
        $step = $this->config('step');

        // Bound the value below by min
        if (\is_numeric($min)) {
            $rules[] = 'min:'.$min;
        }

        // Bound the value above by max
        if (\is_numeric($max)) {
            $rules[] = 'max:'.$max;
        }

        // Require the value to sit on a step counted from min
        if (\is_numeric($step) && $step > 0) {
            $base = \is_numeric($min) ? $min : 0;

            $rules[] = function (string $attribute, mixed $value, \Closure $fail) use ($base, $step): void {
                // Leave a non-number to the numeric rule
                if (! \is_numeric($value)) {
                    return;
                }

                // Count the steps from min and allow for float rounding
                $steps = ($value - $base) / $step;

                // A distance of exactly 1e-9 from a step cannot be built from a decimal input, so >= is equivalent
                // @pest-mutate-ignore: GreaterToGreaterOrEqual
                if (abs($steps - round($steps)) > 1e-9) {
                    $fail(__('aether-fieldtypes::validation.range.step', ['step' => $step]));
                }
            };
        }

        return $rules;
    }
}
