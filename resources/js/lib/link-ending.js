// The query and fragment a Link field stores after an entry's ID, such as `?type=x#hours` in
// `entry::<id>?type=x#hours`. The server splits the value the same way and refuses a query or
// fragment it cannot put on an address.
const ENTRY_REFERENCE = /^entry::[^?# ]*/

// What a query or a fragment may hold: the characters RFC 3986 allows there, plus quotes (encoded in the
// address), `[` and `]` (common in query names) and letters outside ASCII, which browsers encode. A `%` starts
// two hexadecimal digits. The server applies the same rule.
const PART = /^(?:[A-Za-z0-9\-._~!$&'"()*+,;=:@/?[\]]|%[0-9A-Fa-f]{2}|[^\x00-\x7F\p{C}\p{Z}])*$/u

// Whether the text in a query or fragment input can go on an address.
export function isValidPart(text) {
    return PART.test(text)
}

// The bare `entry::<id>` with its query and fragment, neither with its `?` or `#`, or null when the
// value is not an entry.
export function splitEntryValue(value) {
    const match = typeof value === 'string' ? value.match(ENTRY_REFERENCE) : null

    if (! match) {
        return null
    }

    const ending = value.slice(match[0].length)
    const hash = ending.indexOf('#')
    const query = hash === -1 ? ending : ending.slice(0, hash)

    return {
        reference: match[0],
        query: query.replace(/^\?/, ''),
        fragment: hash === -1 ? '' : ending.slice(hash + 1),
    }
}

// Join an entry reference with a typed query and fragment. A `?` or `#` typed or pasted in front is
// dropped, since each input already shows its own.
export function joinEntryValue(reference, query, fragment) {
    // Only the start is trimmed, so a space typed inside stays visible and is refused
    const typedQuery = query.trimStart().replace(/^\?+/, '')
    const typedFragment = fragment.trimStart().replace(/^#+/, '')

    return reference
        + (typedQuery === '' ? '' : `?${typedQuery}`)
        + (typedFragment === '' ? '' : `#${typedFragment}`)
}

// The value to store when core's Link component reports a new one: another entry keeps the query
// and fragment, and any other choice drops them.
export function carryEnding(previous, next) {
    const before = splitEntryValue(previous)
    const after = splitEntryValue(next)

    return before && after ? joinEntryValue(after.reference, before.query, before.fragment) : next
}
