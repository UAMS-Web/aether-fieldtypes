import { describe, expect, it } from 'vitest'
import { carryEnding, joinEntryValue, splitEntryValue } from './link-ending.js'

describe('splitEntryValue', () => {
    it.each([
        ['entry::abc', 'entry::abc', ''],
        ['entry::abc#hours', 'entry::abc', '#hours'],
        ['entry::abc?type=x#hours', 'entry::abc', '?type=x#hours'],
        ['entry::abc hours', 'entry::abc', 'hours'],
    ])('splits %s', (value, reference, ending) => {
        expect(splitEntryValue(value)).toEqual({ reference, ending })
    })

    it.each([null, '@child', 'asset::main::a.pdf', 'https://example.com/#a'])('ignores %s', (value) => {
        expect(splitEntryValue(value)).toBeNull()
    })
})

describe('joinEntryValue', () => {
    it.each([
        ['', 'entry::abc'],
        ['  ', 'entry::abc'],
        ['#hours', 'entry::abc#hours'],
        [' ?type=x ', 'entry::abc?type=x'],
        ['hours', 'entry::abc hours'],
    ])('joins %j', (typed, value) => {
        expect(joinEntryValue('entry::abc', typed)).toBe(value)
    })
})

describe('carryEnding', () => {
    it('keeps the ending when the entry changes', () => {
        expect(carryEnding('entry::abc#hours', 'entry::def')).toBe('entry::def#hours')
    })

    it.each([null, 'https://example.com', '@child'])('drops the ending for %s', (next) => {
        expect(carryEnding('entry::abc#hours', next)).toBe(next)
    })

    it('adds nothing when there was no entry before', () => {
        expect(carryEnding('https://example.com/#a', 'entry::def')).toBe('entry::def')
    })
})
