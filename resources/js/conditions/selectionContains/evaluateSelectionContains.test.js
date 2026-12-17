import { describe, expect, it } from 'vitest';
import { evaluateSelectionContains } from './evaluateSelectionContains.js';

describe('evaluateSelectionContains', () => {
    const run = (target, params) => evaluateSelectionContains({ target, params });

    it('finds an option in an array', () => {
        expect(run(['years', 'days'], ['days'])).toBe(true);
        expect(run(['years'], ['days'])).toBe(false);
    });

    it('finds an option set to a truthy value in an object, and only its own key', () => {
        expect(run({ days: true }, ['days'])).toBe(true);
        expect(run({ days: false }, ['days'])).toBe(false);
        expect(run({ years: true }, ['days'])).toBe(false);
        expect(run({}, ['toString'])).toBe(false);
    });

    it('refuses a scalar target and a condition with no params', () => {
        expect(run('days', ['days'])).toBe(false);
        expect(run(null, ['days'])).toBe(false);
        expect(run(['days'], [])).toBe(false);
        expect(run(['days'], undefined)).toBe(false);
    });
});
