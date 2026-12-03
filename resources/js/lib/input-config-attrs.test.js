import { describe, expect, it } from 'vitest';

import { BOUNDED_INPUT_TYPES, inputAttrsFromConfig } from './input-config-attrs.js';

/**
 * Tests for the attributes the Control Panel input (`CustomInput.vue`) reads from the
 * field config, in particular `min` and `max` (UAMS-Web/aether-fieldtypes#196).
 */
describe('inputAttrsFromConfig', () => {
	// The four fieldtypes that offer both bounds, each in its own value format
	const bounded = [
		['month', '2020-01', '2030-12'],
		['week', '2020-W01', '2030-W52'],
		['number', 1, 10],
		['number', 0.5, 9.5],
	];

	it.each(bounded)('sets min and max on a %s input', (type, min, max) => {
		expect(inputAttrsFromConfig({ min, max }, type)).toEqual({ min, max });
	});

	it.each(BOUNDED_INPUT_TYPES)('sets min and max on every bounded type: %s', (type) => {
		expect(inputAttrsFromConfig({ min: 'a', max: 'b' }, type)).toEqual({ min: 'a', max: 'b' });
	});

	it('sets only the bound the config sets', () => {
		expect(inputAttrsFromConfig({ min: 3 }, 'number')).toEqual({ min: 3 });
		expect(inputAttrsFromConfig({ max: 3 }, 'number')).toEqual({ max: 3 });
	});

	it('keeps a bound of zero', () => {
		expect(inputAttrsFromConfig({ min: 0, max: 0 }, 'number')).toEqual({ min: 0, max: 0 });
	});

	it.each([null, undefined, ''])('sets neither bound when both are %j', (value) => {
		expect(inputAttrsFromConfig({ min: value, max: value }, 'month')).toEqual({});
	});

	it.each(['text', 'email', 'tel', 'password', 'search', 'url', 'color', undefined])(
		'sets neither bound on a %s input',
		(type) => {
			expect(inputAttrsFromConfig({ min: 1, max: 9 }, type)).toEqual({});
		},
	);

	it('copies the length, pattern and keyboard keys whatever the type', () => {
		const config = {
			maxlength: 20,
			autocomplete: 'off',
			minlength: 2,
			pattern: '[a-z]+',
			autocapitalize: 'none',
			autocorrect: 'off',
			inputmode: 'numeric',
		};

		expect(inputAttrsFromConfig(config, 'text')).toEqual(config);
	});

	it('skips an empty unconditional key but keeps an empty autocomplete', () => {
		expect(inputAttrsFromConfig({ pattern: '', inputmode: null, autocomplete: '' }, 'text')).toEqual({
			autocomplete: '',
		});
	});

	it.each([null, undefined])('returns nothing for a %j config', (config) => {
		expect(inputAttrsFromConfig(config, 'number')).toEqual({});
	});
});
