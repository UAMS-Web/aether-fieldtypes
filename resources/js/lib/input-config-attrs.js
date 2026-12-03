/**
 * HTML attributes the Control Panel input reads from the field config.
 *
 * Each key here is one the Control Panel offers and PHP preload passes through
 * (`internal_when_hidden` in `src/Traits/DefinesInputConfigFields.php`); a
 * fieldtype that hides one has it stripped from preload, so it never arrives.
 */

/** Input types the `min` and `max` attributes apply to, per the HTML spec. */
export const BOUNDED_INPUT_TYPES = [
	'date',
	'datetime-local',
	'month',
	'number',
	'range',
	'time',
	'week',
];

/** Keys copied whenever the config sets them, whatever the input type. */
const UNCONDITIONAL_KEYS = ['minlength', 'pattern', 'autocapitalize', 'autocorrect', 'inputmode'];

/** Keys copied only when the input type is one of `BOUNDED_INPUT_TYPES`. */
const BOUND_KEYS = ['min', 'max'];

/**
 * Whether a config value is set: neither `null`, `undefined` nor an empty string.
 *
 * @param {unknown} value  The config value
 * @returns {boolean}
 */
function isSet(value) {
	return value !== null && value !== undefined && value !== '';
}

/**
 * Build the input attributes the field config sets.
 *
 * @param {Record<string, unknown>|null|undefined} config  The field config from preload
 * @param {string|null|undefined} type  The input's `type` attribute
 * @returns {Record<string, unknown>}
 */
export function inputAttrsFromConfig(config, type) {
	const attrs = {};

	if (!config) {
		return attrs;
	}

	// `maxlength` and `autocomplete` keep their earlier test: anything but null or undefined
	if (config.maxlength != null) attrs.maxlength = config.maxlength;
	if (config.autocomplete != null) attrs.autocomplete = config.autocomplete;

	// Copy the keys that apply to every input type
	UNCONDITIONAL_KEYS.forEach((key) => {
		if (isSet(config[key])) attrs[key] = config[key];
	});

	// Copy the bounds only where the input type takes them
	if (BOUNDED_INPUT_TYPES.includes(type)) {
		BOUND_KEYS.forEach((key) => {
			if (isSet(config[key])) attrs[key] = config[key];
		});
	}

	return attrs;
}
