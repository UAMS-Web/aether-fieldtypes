import { describe, expect, it } from 'vitest';
import { evaluateSelectionCount } from './evaluateSelectionCount.js';
import { getByPath, resolveNumericOperand, selectionCountValue } from './helpers.js';

describe('selectionCountValue', () => {
    it.each([
        ['an array', ['a', 'b'], 2],
        ['an empty array', [], 0],
        ['an object', { a: 1, b: 0, c: 1 }, 3],
        ['null', null, 0],
        ['undefined', undefined, 0],
        ['an empty string', '', 0],
        ['a scalar', 'years', 1],
        ['zero', 0, 1],
    ])('counts %s', (_label, target, expected) => {
        expect(selectionCountValue(target)).toBe(expected);
    });
});

describe('getByPath', () => {
    it('reads a top-level and a dotted path, and nothing from a missing object or path', () => {
        expect(getByPath({ a: 1 }, 'a')).toBe(1);
        expect(getByPath({ a: { b: { c: 2 } } }, 'a.b.c')).toBe(2);
        expect(getByPath({ a: null }, 'a.b')).toBeUndefined();
        expect(getByPath(null, 'a')).toBeUndefined();
        expect(getByPath({ a: 1 }, '')).toBeUndefined();
    });
});

describe('resolveNumericOperand', () => {
    it('parses literals and resolves handles from values, then from root', () => {
        expect(resolveNumericOperand('3', {}, {})).toBe(3);
        expect(resolveNumericOperand(' -1.5 ', {}, {})).toBe(-1.5);
        expect(resolveNumericOperand('list', { list: ['a', 'b'] }, {})).toBe(2);
        expect(resolveNumericOperand('n', { n: null }, { n: 4 })).toBe(4);
        expect(resolveNumericOperand('flag', { flag: true }, {})).toBe(1);
        expect(resolveNumericOperand('flag', { flag: false }, {})).toBe(0);
        expect(resolveNumericOperand('s', { s: '7' }, {})).toBe(7);
    });

    it.each([
        ['undefined', undefined],
        ['null', null],
        ['blank', '  '],
        ['a missing handle', 'missing'],
        ['a non-numeric value', 'word'],
    ])('returns NaN for %s', (_label, token) => {
        expect(resolveNumericOperand(token, { word: 'abc' }, {})).toBeNaN();
    });
});

describe('evaluateSelectionCount', () => {
    const run = (target, params, values = {}, root = {}) => evaluateSelectionCount({ target, params, values, root });

    it.each([
        ['gt', ['a', 'b'], ['gt', '1'], true],
        ['gt', ['a'], ['gt', '1'], false],
        ['gte', ['a'], ['gte', '1'], true],
        ['gte', [], ['gte', '1'], false],
        ['lt', [], ['lt', '1'], true],
        ['lt', ['a'], ['lt', '1'], false],
        ['lte', ['a'], ['lte', '1'], true],
        ['lte', ['a', 'b'], ['lte', '1'], false],
        ['equals', ['a'], ['equals', '1'], true],
        ['equal', ['a'], ['equal', '1'], true],
        ['eq', ['a', 'b'], ['eq', '1'], false],
        ['not', ['a', 'b'], ['not', '1'], true],
        ['notequal', ['a'], ['notequal', '1'], false],
        ['notequals', [], ['notequals', '1'], true],
        ['neq', ['a'], ['neq', '1'], false],
        ['between inside', ['a', 'b'], ['between', '1', '2'], true],
        ['between at the lower bound', ['a'], ['between', '1', '2'], true],
        ['between below', [], ['between', '1', '2'], false],
        ['between above', ['a', 'b', 'c'], ['between', '1', '2'], false],
        ['between with a bound that does not resolve', ['a'], ['between', '1', 'missing'], false],
        ['between with a lower bound that does not resolve', ['a'], ['between', 'missing', '2'], false],
        ['an unknown operator', ['a'], ['about', '1'], false],
    ])('compares with %s', (_label, target, params, expected) => {
        expect(run(target, params)).toBe(expected);
    });

    it('refuses a condition with no params', () => {
        expect(run(['a'], [])).toBe(false);
        expect(run(['a'], undefined)).toBe(false);
    });

    it('reads an operand from another field', () => {
        expect(run(['a', 'b'], ['equals', 'limit'], { limit: 2 })).toBe(true);
        expect(run(['a', 'b'], ['equals', 'limit'], {}, { limit: 3 })).toBe(false);
    });
});
