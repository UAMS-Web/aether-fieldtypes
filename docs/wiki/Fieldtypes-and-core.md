Written against v0.3.0. Statamic behavior is named with the version it was read at.

This page records why the add-on's fieldtypes are shaped the way they are, and how they relate to Statamic's own fieldtypes and to the form fieldtypes that Statamic 6.44 adds. The per-fieldtype reference (handles, options, stored values, partials) stays on the fieldtype pages; this page links to it rather than repeating it.

- [Packaged fieldtypes, not a configurable Text](#packaged-fieldtypes-not-a-configurable-text)
- [How core Statamic handles the same values](#how-core-statamic-handles-the-same-values)
- [Statamic 6.44 form fieldtypes](#statamic-644-form-fieldtypes)
- [Where Text differs from core Text](#where-text-differs-from-core-text)
- [Open questions](#open-questions)

## Packaged fieldtypes, not a configurable Text

**Each kind of value has its own fieldtype, ready to use.** An editor who needs an email address picks Email; nobody starts from Text and then sets its input type. This is deliberate: an editor should not have to remember which Text options turn it into an email field.

Text is shaped to match. Its input type is fixed at `text` (the `input_type` option is hidden), and its autocomplete list is narrower than core's. Among the values it leaves out are the ones a packaged fieldtype carries: `email`, `url`, `tel` and the `tel-*` family, and the password values. The values that would make Text a different kind of field live on the fieldtype for that kind:

| Value | Fieldtype | What it packages |
| --- | --- | --- |
| Plain single-line text | [Text](Fieldtypes-text-and-numbers.md#text) | input type `text` |
| Email address | [Email](Fieldtypes-text-and-numbers.md#email) | input type, autocomplete and keyboard for email; Laravel's `email` rule |
| Web address | [URL](Fieldtypes-text-and-numbers.md#url) | input type and keyboard for URLs; Laravel's `url` rule |
| Telephone number | [Phone](Fieldtypes-text-and-numbers.md#phone) | input type `tel` and a format preset (international, national, SMS short code) |
| Password | [Password](Fieldtypes-text-and-numbers.md#password) | input type `password`, password autocomplete values |
| Username | [Username](Fieldtypes-text-and-numbers.md#username) | `username` autocomplete, no autocorrect or spellcheck |
| Whole number | [Integer](Fieldtypes-text-and-numbers.md#integer) | input type `number`, numeric keyboard, integer-typed `default`, `min`, `max` and `step` |
| Decimal number | [Decimal Number (Floatval)](Fieldtypes-text-and-numbers.md#decimal-number-floatval) | input type `number`, numeric keyboard, float-typed `default`, `min`, `max` and `step` |

The fieldtype pages are the reference for each row; the table only shows where each concern lives.

## How core Statamic handles the same values

Core Statamic takes the other approach in blueprints: one `Text` fieldtype with an **Input Type** select (`color`, `date`, `email`, `hidden`, `month`, `number`, `password`, `tel`, `text`, `time`, `url`, `week`) and an autocomplete list that includes `email`, `tel` and `url`. Core has no packaged email, URL or phone fieldtype for entry or global blueprints. This holds at Statamic 6.42 and at 6.44: the 6.44 `Text` fieldtype adds preview and sample-value methods and leaves its options unchanged.

The add-on's Text extends core's `Text` and keeps its handle, `text`. With the add-on installed, every field of `type: text` uses the add-on's class.

## Statamic 6.44 form fieldtypes

Statamic 6.44 adds **form fieldtypes** for its forms builder. A form fieldtype is not a blueprint fieldtype: it exists only in the forms builder and in form rendering, and it turns the builder's choices into an ordinary blueprint field. Several of them do for forms what this add-on does for every blueprint, packaging a text field for one kind of value:

| Form fieldtype | Field it builds |
| --- | --- |
| `short_answer` | `type: text` |
| `email` | `type: text`, input type `email`, and the `email` validation rule |
| `website` | `type: text`, input type `url`, and the `url` validation rule |
| `phone` | `type: text`, input type `tel` |
| `name` | `type: text`, autocomplete `name`, and a rule that rejects digits |

Read from `src/Forms/Fieldtypes/` at Statamic `v6.44.0`. Each one offers only a placeholder in the builder.

Two consequences follow from the code, and neither has been run against a 6.44 install yet:

- **All five build `type: text`**, so with this add-on installed they build fields that use the add-on's Text, with only the options the form fieldtype sets.
- **Three handles are shared.** Statamic looks a forms-builder handle up among its form fieldtypes first, and only wraps an ordinary fieldtype when no form fieldtype has that handle. The add-on's Email, Name and Phone fieldtypes use the handles `email`, `name` and `phone`, so in the 6.44 forms builder those handles resolve to core's form fieldtypes rather than to the add-on's. A fieldtype whose handle no form fieldtype uses (for example `address`) is wrapped and keeps all of its own options.

Which of the overlapping fieldtypes to keep, retire or hide is open: see [Decide which fieldtypes core Forms 2 replaces](https://github.com/UAMS-Web/aether-fieldtypes/issues/78).

## Where Text differs from core Text

Measured on `main` at `2614c3a` against Statamic `v6.42.0`:

- **Number casting.** Core's `Text` stores a number when its input type is `number`. The add-on's Text replaces that step ([Value processing](Fieldtypes-text-and-numbers.md#value-processing)), so a value is stored as entered. With the input type fixed at `text`, this matters only for a blueprint that sets `input_type: number` by hand; numbers belong to Integer and Decimal Number.
- **Character limit.** Core offers **Character Limit** (`character_limit`). The add-on's Text does not offer `character_limit`, though its Control Panel component and front-end partial both honor it when a blueprint sets it. It offers `maxlength`, also labeled "Character Limit", which currently has no effect: see [`maxlength` and `minlength` set on `Text` never reach the input](https://github.com/UAMS-Web/aether-fieldtypes/issues/131).
- **Added options.** The input mask, case transform, dynamic default value, debounce and the HTML input attributes described under [Shared behavior of the input fieldtypes](Fieldtypes-text-and-numbers.md#shared-behavior-of-the-input-fieldtypes) have no core counterpart. Core's Control Panel component reads `debounce` but offers no option for it.

The full comparison, with file and line references for both versions, is on [Compare the `Text` fieldtype with core before and after Statamic 6.44](https://github.com/UAMS-Web/aether-fieldtypes/issues/114).

## Open questions

- Whether the add-on keeps the `text` handle or moves Text to its own, and what that means for the Statamic 6.44 form fieldtypes: [#78](https://github.com/UAMS-Web/aether-fieldtypes/issues/78).
- Which view renders a `type: text` form field under Statamic 6.44, which ships one view per form fieldtype and none named `text`: not yet determined.
