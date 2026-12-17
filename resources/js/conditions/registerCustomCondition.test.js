import { afterEach, describe, expect, it, vi } from 'vitest';
import { registerCustomCondition } from './registerCustomCondition.js';

describe('registerCustomCondition', () => {
    afterEach(() => {
        vi.unstubAllGlobals();
    });

    it('adds the condition to Statamic and to the window registry', () => {
        const add = vi.fn();
        vi.stubGlobal('Statamic', { $conditions: { add } });
        vi.stubGlobal('window', {});
        const fn = () => true;

        registerCustomCondition('probe', fn);

        expect(add).toHaveBeenCalledWith('probe', fn);
        expect(globalThis.window.StatamicCustomConditions.probe).toBe(fn);
    });

    it('keeps the window registry when Statamic has no condition registry', () => {
        vi.stubGlobal('Statamic', {});
        vi.stubGlobal('window', { StatamicCustomConditions: { other: () => false } });
        const fn = () => true;

        registerCustomCondition('probe', fn);

        expect(Object.keys(globalThis.window.StatamicCustomConditions)).toEqual(['other', 'probe']);
    });

    it('registers with Statamic when there is no window', () => {
        const add = vi.fn();
        vi.stubGlobal('Statamic', { $conditions: { add } });
        const fn = () => true;

        expect(() => registerCustomCondition('probe', fn)).not.toThrow();
        expect(add).toHaveBeenCalledWith('probe', fn);
    });
});
