import { describe, expect, it } from 'vitest';
import { numberMajorErrors } from './number-major-errors.js';

/**
 * A stand-in for the component's errs(), reading a bag keyed by the dotted suffix.
 */
function errsFrom(bag) {
	return (dotSuffix = '') => bag[dotSuffix] ?? [];
}

describe('the errors of a number component', () => {
	it('marks a flat input invalid and leaves its message to the field', () => {
		const errs = errsFrom({ '': ['Must be an integer.'] });

		expect(numberMajorErrors(errs, 'value', true)).toEqual({ invalid: true, messages: [] });
	});

	it('marks a flat input valid when the field has no message', () => {
		expect(numberMajorErrors(errsFrom({}), 'value', true)).toEqual({ invalid: false, messages: [] });
	});

	it("prints a nested component's own message under its input", () => {
		const errs = errsFrom({ min: ['Must be an integer.'], max: ['Must be a number.'] });

		expect(numberMajorErrors(errs, 'min', false)).toEqual({ invalid: true, messages: ['Must be an integer.'] });
		expect(numberMajorErrors(errs, 'max', false)).toEqual({ invalid: true, messages: ['Must be a number.'] });
	});

	it("leaves a nested input valid when only the field's own handle has a message", () => {
		const errs = errsFrom({ '': ['The field is invalid.'] });

		expect(numberMajorErrors(errs, 'value', false)).toEqual({ invalid: false, messages: [] });
	});
});
