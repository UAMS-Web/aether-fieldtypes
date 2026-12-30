Statamic behavior is named with the version it was read at.

This page records why the add-on's fieldtypes are shaped the way they are, and how they relate to Statamic's own fieldtypes and to the form fieldtypes that Statamic 6.44 adds. The per-fieldtype reference (handles, options, stored values, partials) stays on the fieldtype pages; this page links to it rather than repeating it.

- [Packaged fieldtypes, not a configurable Text](#packaged-fieldtypes-not-a-configurable-text)
- [Covering the HTML input element](#covering-the-html-input-element)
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
| Slider | [Range](Fieldtypes-text-and-numbers.md#range) | input type `range`, selectable in forms, `min`, `max` and `step` validated |

The fieldtype pages are the reference for each row; the table only shows where each concern lives.

## Covering the HTML input element

**Much of the add-on exists to support a large share of what the HTML `<input>` element can do**, most of its input types and the attributes that go with them, where core Statamic has no fieldtype for many of them. The new fieldtypes and the changes to core's fieldtypes both serve that aim. Covering every input type is not a goal in itself.

**The same aim extends to the element's other attributes, where an attribute is applicable, reasonable and feasible to support.** That is why the shared schema carries options such as `minlength`, `maxlength`, `pattern`, `min`, `max`, `step`, `inputmode`, `autocomplete`, `autocapitalize`, `autocorrect`, `spellcheck`, `enterkeyhint` and the global attributes, and why many of them are hidden on a given fieldtype: an attribute that does not apply to a fieldtype's input type, or that the fieldtype sets itself, is not offered there.

An option that a fieldtype offers reaches the Control Panel input. `autocapitalize`, `autocorrect`, `inputmode`, `min`, `minlength`, `max`, `maxlength` and `pattern` are flagged `internal_when_hidden` in the schema: their values are removed before they reach the component only on a fieldtype that hides the option, so a value left in a blueprint for a hidden option has no effect.

The shared config schema (`src/Traits/DefinesInputConfigFields.php`) is written against 22 input types: each attribute option carries an `if` condition naming the input types it applies to, and across those conditions the schema names `button`, `checkbox`, `color`, `date`, `datetime-local`, `email`, `file`, `hidden`, `image`, `month`, `number`, `password`, `radio`, `range`, `reset`, `search`, `submit`, `tel`, `text`, `time`, `url` and `week`. So an option such as `minlength` shows only on fieldtypes whose input type it applies to.

Which fieldtype provides each type, read on `main` at `2614c3a` against Statamic `v6.42.0`:

| Input type | Core: a `Text` input type | Core: a fieldtype named for it | Add-on fieldtype |
| --- | --- | --- | --- |
| `button` | no | no | [Trigger](Fieldtypes-choices.md#trigger) (Control Panel only) |
| `checkbox` | no | Checkboxes | [Checkboxes](Fieldtypes-choices.md#checkboxes), [Option](Fieldtypes-choices.md#option) |
| `color` | yes | Color (Control Panel only) | none; core's Color |
| `date` | yes | Date | [Date](Fieldtypes-dates-and-times.md#date) |
| `datetime-local` | no | no | none found |
| `email` | yes | no | [Email](Fieldtypes-text-and-numbers.md#email) |
| `file` | no | Files; Assets renders one in forms | [Assets](Fieldtypes-composite-media-and-layout.md#assets), in forms through the `files` partial |
| `hidden` | yes | Hidden | [Hidden](Fieldtypes-text-and-numbers.md#hidden) |
| `image` | no | no | none; skipped on purpose |
| `month` | yes | no | [Month](Fieldtypes-dates-and-times.md#month) |
| `number` | yes | Integer, Floatval | [Integer](Fieldtypes-text-and-numbers.md#integer), [Decimal Number](Fieldtypes-text-and-numbers.md#decimal-number-floatval) |
| `password` | yes | no | [Password](Fieldtypes-text-and-numbers.md#password) |
| `radio` | no | Radio | [Radio](Fieldtypes-choices.md#radio), [Option](Fieldtypes-choices.md#option) |
| `range` | yes | Range | [Range](Fieldtypes-text-and-numbers.md#range) |
| `reset` | no | no | none; not needed |
| `search` | no | no | none; skipped on purpose |
| `submit` | no | no | none; not needed (a form's submit button belongs to the form template) |
| `tel` | yes | no | [Phone](Fieldtypes-text-and-numbers.md#phone) |
| `text` | yes (default) | Text | [Text](Fieldtypes-text-and-numbers.md#text), and the text-based fieldtypes such as Username, Identifier and ZIP Code |
| `time` | yes | Time | [Time](Fieldtypes-dates-and-times.md#time) |
| `url` | yes | no | [URL](Fieldtypes-text-and-numbers.md#url) |
| `week` | yes | no | [Week](Fieldtypes-dates-and-times.md#week) |

How the columns were read:

- **Core: a `Text` input type** is the Input Type option of core's `Text` (`src/Fieldtypes/Text.php` at `v6.42.0`): a value an editor can pick, not a fieldtype of its own.
- **Core: a fieldtype named for it** is a class of that name in core's `src/Fieldtypes/`. Core's `ColorFieldtype.vue` renders `<input type="color">` and `RangeFieldtype.vue` renders `<input type="range">`, at both `v6.42.0` and `v6.44.0`. Neither Color nor Range sets `$selectableInForms`, so both take the base `Fieldtype` default, `false`, and neither has a form view: they are Control Panel fieldtypes only. In forms, core's Assets and Files form views render `<input type="file">` at `v6.42.0`.
- **Add-on fieldtype** is a fieldtype whose `input_type` default is that type, whose form partial in `resources/views/forms/fields/` renders an `<input>` of that type for the field's own value, or that covers the type's purpose another way: Trigger renders a Control Panel button and is not selectable in forms, and Assets is the add-on's file field. "None found" means none of these searches found one; it is not a claim that the type can never be produced, for example by a blueprint setting `input_type` by hand.

**Gaps.** `datetime-local` has no fieldtype in core (`v6.42.0` or `v6.44.0`) or in the add-on. `search` has none in either, and the add-on skips it on purpose; the reason is not recorded yet. `image` has none in either, and the add-on skips it on purpose: an image input is a graphical submit button, which acts on the form rather than storing a value, like `reset` and `submit`. Core's only `image` matches are file-type names, not an input type. `color` exists in core for the Control Panel and has no form version in either. `reset` and `submit` act on a whole form rather than storing a field value, so neither is expected as a fieldtype.

**Statamic 6.44 form fieldtypes.** At `v6.44.0`, core's form fieldtypes add two of these types for forms only: `upload` renders `<input type="file">` (and Files becomes not selectable in forms), and `star_rating` renders `<input type="range">` for a rating rather than a general range.

## How core Statamic handles the same values

Core Statamic takes the other approach in blueprints: one `Text` fieldtype with an **Input Type** select (`color`, `date`, `email`, `hidden`, `month`, `number`, `password`, `tel`, `text`, `time`, `url`, `week`) and an autocomplete list that includes `email`, `tel` and `url`. Core has no packaged email, URL or phone fieldtype for entry or global blueprints. This holds at Statamic 6.42 and at 6.44: the 6.44 `Text` fieldtype adds preview and sample-value methods and leaves its options unchanged.

The add-on's Text extends core's `Text` and keeps its handle, `text`. With the add-on installed, every field of `type: text` uses the add-on's class.

The add-on's Link extends core's `Link` and keeps its handle, `link`. It also replaces core's `entry` link type through `Link::extend()`, which Statamic documents for adding a type but not for replacing one; a test fails if a Statamic release stops honoring it. See [Link](Fieldtypes-composite-media-and-layout.md#link).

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

- **Number casting.** Core's `Text` stores a number when its input type is `number`. The add-on's Text replaces that step ([Value processing](Fieldtypes-text-and-numbers.md#value-processing)), so a value is stored as entered. With the input type fixed at `text`, this matters only for a blueprint that sets `input_type: number` by hand; numbers belong to Integer and Decimal Number, which cast a numeric value to an `int` or a `float` as core's own fieldtypes do.
- **Character limit.** Core offers **Character Limit** (`character_limit`). The add-on's Text does not offer `character_limit`, though its Control Panel component and front-end partial both honor it when a blueprint sets it. It offers `maxlength`, also labeled "Character Limit", which reaches both the Control Panel input and the form partial; the partial emits one `maxlength` attribute, and `character_limit` wins when a blueprint sets both. Before the fix tracked in [`maxlength` and `minlength` set on `Text` never reach the input](https://github.com/UAMS-Web/aether-fieldtypes/issues/131), the value was removed before it reached either.
- **Added options.** The input mask, case transform, dynamic default value, debounce and the HTML input attributes described under [Shared behavior of the input fieldtypes](Fieldtypes-text-and-numbers.md#shared-behavior-of-the-input-fieldtypes) have no core counterpart. Core's Control Panel component reads `debounce` but offers no option for it.

The full comparison, with file and line references for both versions, is on [Compare the `Text` fieldtype with core before and after Statamic 6.44](https://github.com/UAMS-Web/aether-fieldtypes/issues/114).

## Open questions

- Whether the add-on keeps the `text` handle or moves Text to its own, and what that means for the Statamic 6.44 form fieldtypes: [#78](https://github.com/UAMS-Web/aether-fieldtypes/issues/78).
- Which view renders a `type: text` form field under Statamic 6.44, which ships one view per form fieldtype and none named `text`: not yet determined.
