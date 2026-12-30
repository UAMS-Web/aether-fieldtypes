import { describe, expect, it } from 'vitest'
import { carryEnding, isValidPart, joinEntryValue, splitEntryValue } from './link-ending.js'

describe('splitEntryValue', () => {
    it.each([
        ['entry::abc', '', ''],
        ['entry::abc#hours', '', 'hours'],
        ['entry::abc?type=x', 'type=x', ''],
        ['entry::abc?type=x#hours', 'type=x', 'hours'],
        ['entry::abc?a=1?b', 'a=1?b', ''],
    ])('splits %s', (value, query, fragment) => {
        expect(splitEntryValue(value)).toEqual({ reference: 'entry::abc', query, fragment })
    })

    it.each([null, '@child', 'asset::main::a.pdf', 'https://example.com/#a'])('ignores %s', (value) => {
        expect(splitEntryValue(value)).toBeNull()
    })
})

describe('joinEntryValue', () => {
    it.each([
        ['', '', 'entry::abc'],
        ['  ', ' ', 'entry::abc'],
        ['??type=x', '##hours', 'entry::abc?type=x#hours'],
        ['', 'two words', 'entry::abc#two words'],
        ['', 'hours', 'entry::abc#hours'],
        ['', '#hours', 'entry::abc#hours'],
        [' type=x', '', 'entry::abc?type=x'],
        ['?type=x', 'hours', 'entry::abc?type=x#hours'],
        ['type=x#hours', '', 'entry::abc?type=x#hours'],
    ])('joins %j and %j', (query, fragment, value) => {
        expect(joinEntryValue('entry::abc', query, fragment)).toBe(value)
    })
})

describe('carryEnding', () => {
    it('keeps the query and fragment when the entry changes', () => {
        expect(carryEnding('entry::abc?a=1#hours', 'entry::def')).toBe('entry::def?a=1#hours')
    })

    it.each([null, 'https://example.com', '@child'])('drops them for %s', (next) => {
        expect(carryEnding('entry::abc#hours', next)).toBe(next)
    })

    it('adds nothing when there was no entry before', () => {
        expect(carryEnding('https://example.com/#a', 'entry::def')).toBe('entry::def')
    })
})

describe('isValidPart', () => {
    it.each(['', 'hours', 'type=x&b[]=2', 'a%20b', 'café', 'a/b?c', "(1)*+,;:@!$~."])('accepts %j', (text) => {
        expect(isValidPart(text)).toBe(true)
    })

    it.each(['a b', 'a"b', "a'b", '<b>', '{a}', 'a|b', 'a^b', 'a`b', 'a\\b', 'a#b', '100%', '%zz', 'a\n'])('refuses %j', (text) => {
        expect(isValidPart(text)).toBe(false)
    })
})
