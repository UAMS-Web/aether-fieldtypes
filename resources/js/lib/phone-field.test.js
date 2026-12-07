import { describe, expect, it } from 'vitest';
import { phoneDisplayValue, phoneStoredValue } from './phone-field.js';

// The expected strings are what `libphonenumber-js` 1.13.18 produces. A metadata release that
// changes how a US or GB number is formatted fails here, which is the point of pinning them.
describe('phoneDisplayValue', () => {
    it('shows a US number in national format by default', () => {
        expect(phoneDisplayValue('5015551234', {})).toBe('(501) 555-1234');
    });

    it('shows a US number in national format under tel-national', () => {
        expect(phoneDisplayValue('5015551234', { autocomplete: 'tel-national' })).toBe('(501) 555-1234');
        expect(phoneDisplayValue('+15015551234', { autocomplete: 'tel-national' })).toBe('(501) 555-1234');
    });

    it('shows a US number in international format under tel', () => {
        expect(phoneDisplayValue('5015551234', { autocomplete: 'tel' })).toBe('+1 501 555 1234');
    });

    it('shows international format under any other autocomplete', () => {
        expect(phoneDisplayValue('5015551234', { autocomplete: 'off' })).toBe('+1 501 555 1234');
    });

    it.each([
        ['letters only', 'abc', ''],
        ['a stray separator', '1-5', '1 5'],
        ['a country code and one digit', '+15', '+1 5'],
        ['a leading letter', 'a5', '5'],
    ])('passes input that does not parse (%s) through AsYouType', (_label, input, shown) => {
        expect(phoneDisplayValue(input, {})).toBe(shown);
        expect(phoneDisplayValue(input, { autocomplete: 'tel' })).toBe(shown);
    });

    it('shows the value as it is with parse_as_phone: false', () => {
        expect(phoneDisplayValue('5015551234', { parse_as_phone: false })).toBe('5015551234');
        expect(phoneDisplayValue('abc', { parse_as_phone: false, autocomplete: 'tel' })).toBe('abc');
    });

    it('parses when parse_as_phone is anything other than false', () => {
        expect(phoneDisplayValue('5015551234', { parse_as_phone: true })).toBe('(501) 555-1234');
        expect(phoneDisplayValue('5015551234', { parse_as_phone: null })).toBe('(501) 555-1234');
    });

    it.each([[''], [null], [undefined]])('shows an empty string for %j', (value) => {
        expect(phoneDisplayValue(value, {})).toBe('');
    });

    it('reads a number in the configured country', () => {
        expect(phoneDisplayValue('02079460958', { country: 'GB' })).toBe('020 7946 0958');
        expect(phoneDisplayValue('02079460958', { country: 'GB', autocomplete: 'tel' })).toBe('+44 20 7946 0958');
    });

    it('runs AsYouType in the configured country', () => {
        expect(phoneDisplayValue('1-5', { country: 'GB' })).toBe('15');
    });
});

describe('phoneStoredValue', () => {
    it('stores the E.164 number for input that parses', () => {
        expect(phoneStoredValue('(501) 555-1234', {})).toBe('+15015551234');
        expect(phoneStoredValue('501.555.1234', { autocomplete: 'tel' })).toBe('+15015551234');
    });

    it('stores input that does not parse as typed', () => {
        expect(phoneStoredValue('abc', {})).toBe('abc');
        expect(phoneStoredValue('1-5', {})).toBe('1-5');
    });

    it('stores input as typed with parse_as_phone: false', () => {
        expect(phoneStoredValue('(501) 555-1234', { parse_as_phone: false })).toBe('(501) 555-1234');
    });

    it('stores the E.164 number in the configured country', () => {
        expect(phoneStoredValue('020 7946 0958', { country: 'GB' })).toBe('+442079460958');
    });

    it('reads a number without a country code as US when no country is set', () => {
        expect(phoneStoredValue('020 7946 0958', {})).toBe('+102079460958');
        expect(phoneStoredValue('5015551234', { country: '' })).toBe('+15015551234');
    });
});
