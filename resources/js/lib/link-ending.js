// The query and fragment a Link field stores after an entry's ID, such as `?type=x#hours` in
// `entry::<id>?type=x#hours`. The server splits the value the same way and refuses an ending that
// is neither.
const ENTRY_REFERENCE = /^entry::[^?# ]*/

// The bare `entry::<id>` and what follows it, or null when the value is not an entry.
export function splitEntryValue(value) {
    const match = typeof value === 'string' ? value.match(ENTRY_REFERENCE) : null

    if (! match) {
        return null
    }

    return { reference: match[0], ending: value.slice(match[0].length).trimStart() }
}

// Join an entry reference and the typed ending. Text that starts with neither `?` nor `#` is kept
// apart from the ID by a space, so the server can refuse it instead of reading it as part of the ID.
export function joinEntryValue(reference, typed) {
    const ending = typed.trim()

    if (ending === '') {
        return reference
    }

    return /^[?#]/.test(ending) ? reference + ending : `${reference} ${ending}`
}

// The value to store when core's Link component reports a new one: another entry keeps the typed
// ending, and any other choice drops it.
export function carryEnding(previous, next) {
    const before = splitEntryValue(previous)
    const after = splitEntryValue(next)

    return before && after ? joinEntryValue(after.reference, before.ending) : next
}
