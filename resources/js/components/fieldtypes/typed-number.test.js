import { describe, expect, it } from 'vitest';
import { typedNumber } from './typed-number.js';

describe('text typed into a number input', () => {
	it.each([
		['12,000', false],
		['1.5', false],
		['twelve', false],
		['12,000', true],
		['twelve', true],
		['Infinity', true],
		['1.', true],
		['1.0', true],
		['-', false],
	])('keeps %s as typed (decimals: %s)', (text, allowsDecimals) => {
		expect(typedNumber(text, allowsDecimals)).toBe(text);
	});

	it.each([
		['12', false, 12],
		['-3', false, -3],
		['0', false, 0],
		['1.05', true, 1.05],
		['7', true, 7],
	])('turns %s into a number (decimals: %s)', (text, allowsDecimals, number) => {
		expect(typedNumber(text, allowsDecimals)).toBe(number);
	});
});
