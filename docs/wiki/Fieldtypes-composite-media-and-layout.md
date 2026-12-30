This page covers the composite fieldtypes (`address`, `name`, `gps`, `quantitative_value`, `product`, `total`, `signature`), the media fieldtypes (`assets`, `audio`, `video`) and the layout fieldtypes (`replicator`, `section`, `subsection`, `html`). Handles are derived by Statamic from the class name in snake case; none of these classes sets `$handle`. Where a fieldtype extends a Statamic core fieldtype, only what the add-on adds or changes is described; the core options are inherited unchanged.

- [Address](#address)
- [Name](#name)
- [Link](#link)
- [Gps](#gps)
- [QuantitativeValue](#quantitativevalue)
- [Assets](#assets)
- [Audio](#audio)
- [Video](#video)
- [Signature](#signature)
- [Replicator](#replicator)
- [Section](#section)
- [Subsection](#subsection)
- [Html](#html)
- [Product](#product)
- [Total](#total)

Related pages: [Validation rules](Validation-rules.md), [Form field partials](Form-field-partials.md), [Map settings](Map-settings.md).

## Address

A structured postal address with American, Canadian and International formats. It is a custom fieldtype built on the `HasSubfields` trait, not a fork of a core fieldtype.

- Handle: `address`
- Selectable in form blueprints: yes (`$selectableInForms = true`)
- Form partial: `resources/views/forms/fields/address.antlers.html`

### Control Panel config options

All options appear in a `Subfields` section.

| Name | Type | Default | Effect |
| --- | --- | --- | --- |
| `preset` | select | `american` | Address Format: `american`, `canadian` or `international`. Chooses which state/province subfield applies and whether `country` is offered. |
| `<subfield>_include` | toggle | `true` for every subfield | Include the subfield. |
| `<subfield>_required` | toggle | see below | Whether the subfield is required when the field itself is required. |
| `<subfield>_label` | text | the subfield's default label | Label override. |
| `<subfield>_placeholder` | text | none | Placeholder; offered only for text subfields. |
| `<subfield>_default` | text or select | empty | Default value for the subfield. |
| `<subfield>_select_value_type` | radio | `label` | For select subfields: store the option label (`label`) or its key (`key`). |
| `<subfield>_width` | width | `100` | Width of the subfield in the Control Panel and form layout. |

The `<subfield>` prefixes, with their default `_required` and default `_width`:

| Subfield handle | Shown for preset | Required default | Width default |
| --- | --- | --- | --- |
| `street_address` | all | yes | `100` |
| `address_line_2` | all | no | `100` |
| `city` | all | yes | `50` |
| `state_province_region_american` | `american` | yes | `50` |
| `state_province_region_canadian` | `canadian` | yes | `50` |
| `state_province_region_international` | `international` | yes | `50` |
| `postal_code` | all | yes | `50` |
| `country` | `international` | yes | `50` |

The three `state_province_region_*` subfields share the canonical storage key `state_province_region`. The American variant offers U.S. states, territories and the District of Columbia, the Canadian variant offers provinces and territories, and the international variant is free text. `country` is a select of ISO 3166-1 alpha-2 codes. The `postal_code` subfield has a placeholder default of `e.g., 12345 or 12345-6789`.

The `_select_value_type` setting is applied by the Control Panel component (`HasSubfields.vue`), which writes the option label when set to `label` and the option key when set to `key`. The PHP `process()` method stores what it receives.

### Stored value

A flat map keyed by the canonical subfield handle: `street_address`, `address_line_2`, `city`, `state_province_region`, `postal_code` and (international) `country`. When at least one subfield holds a non-blank value, `process()` also writes a `preset` key with the configured preset (the first preset, `american`, when unset). An address with every subfield blank is stored as an empty array.

### Validation

- The field-level rule is `array`.
- Each visible subfield gets `required` when the field's `validate` contains `required`, the subfield is included and its `_required` toggle is on; otherwise `nullable`. Subfields hidden by the current preset are skipped.
- When the blueprint validation uses `sometimes`, the nested rules honor it.
- For the American preset (and when no preset is set, because `american` is the default), the `postal_code` subfield also gets the [`ZipCode`](Validation-rules.md#zipcode) rule after its `required` or `nullable` rule. Five digits or ZIP+4 pass, and anything else fails with a message naming the Postal Code. An empty optional postal code still passes. The Canadian and international presets and every other subfield have no format rule. A subclass adds format rules to a subfield by overriding `getSubfieldFormatRules()`.

### Form rendering

`extraRenderableFieldData()` adds `state_options_american`, `state_options_canadian` and `country_options` (code to name maps) to the partial's scope so the partial can render dropdowns. The submitted value is the option code.

```yaml
-
  handle: mailing_address
  field:
    type: address
    display: Mailing Address
    preset: canadian
    validate:
      - required
    address_line_2_include: false
```

## Name

A structured personal name built on the `HasSubfields` trait. It has no preset.

- Handle: `name`
- Selectable in form blueprints: yes
- Form partial: `resources/views/forms/fields/name.antlers.html`

### Control Panel config options

The same per-subfield option families as [Address](#address) (`_include`, `_required`, `_label`, `_placeholder`, `_default`, `_width`) in a `Subfields` section. Name subfields are all text, so there is no `_select_value_type`, and no `preset` option.

| Subfield | Included by default | Required by default | Placeholder default | Width default |
| --- | --- | --- | --- | --- |
| `prefix` | no | no | `e.g. Dr., Mr., Ms.` | `50` |
| `first_name` | yes | yes | `Enter first name` | `50` |
| `middle_name` | no | no | `Enter middle name` | `50` |
| `last_name` | yes | yes | `Enter last name` | `50` |
| `suffix` | no | no | `e.g. Jr., Sr., III` | `50` |

### Stored value and validation

Stored as a flat map under the field handle (`prefix`, `first_name`, `middle_name`, `last_name`, `suffix`). Validation follows the same rules as Address: the field is an `array`, and each included subfield is `required` when the field is required and the subfield's `_required` toggle is on, otherwise `nullable`. The `process()` method keeps an array as is and turns anything else into an empty array; it does not add a `preset` key.

## Link

The add-on's Link extends core's and keeps its handle, `link`, so every Link field uses it. It differs from core in one way: a link to an entry can also point at a section of that page, or carry a query.

### Link to a section of a page

1. Choose **Entry** and pick the entry.
2. To point at a section, type its name in the input marked `#`, such as `hours`.
3. To add a query, type it in the input marked `?`, such as `type=x`. Both can be filled.
4. Save.

The link follows the entry when its address changes and keeps what was typed. The add-on does not check that the section exists on the page.

### Stored value and output

The value is `entry::<id>` followed by `?` and the query and `#` and the fragment, as in links in text. A value with nothing typed is stored and rendered as core does it. On the page the address is the entry's address with the ending; `title` and the entry's other values read as before.

### Validation

A `?` typed in front of the query, or a `#` in front of the fragment, is removed.

The query and the fragment cannot hold spaces, angle brackets, braces, pipes, backslashes, `^`, a backtick or a `%` that is not followed by two hexadecimal digits. Write a space as `%20`. Quotes can be typed; the address on the page holds `%27` for `'` and `%22` for `"`, and the stored value keeps what was typed. The input says so as you type, and saving is refused with a message that names the part. A value written by hand or by an import is held to the same rule, and anything after the entry's ID must start with `?` or `#`.

## Gps

A latitude and longitude picker. It replaces a free-text "lat, lng" string with a structured value chosen on an interactive Leaflet and OpenStreetMap map in the Control Panel.

- Handle: `gps`
- Display title: `GPS / Map`; category `special`
- Selectable in collection blueprints: yes. Selectable in form blueprints: no (`$selectableInForms = false`)
- Form partial: none

### Control Panel config options

In a `Map Defaults` section:

| Name | Type | Default | Effect |
| --- | --- | --- | --- |
| `default_latitude` | text | unset | Latitude the picker centers on before a marker is placed. Falls back to `maps.default.latitude`. |
| `default_longitude` | text | unset | Longitude the picker centers on before a marker is placed. Falls back to `maps.default.longitude`. |
| `default_zoom` | integer | unset | Initial zoom, described in the field as 0 (world) to 19 (building). Falls back to `maps.default.zoom`. |
| `enable_address_search` | toggle | `false` | Shows an address-search box in the picker (see below). |

The map defaults, tile source and aerial layer come from `config/maps.php`; see [Map settings](Map-settings.md).

### Picker behavior

The component offers a Street and Aerial layer toggle, a paste box for coordinates (decimal, DMS, `geo:` URI and UTM formats are accepted per its on-screen instructions), a draggable marker, reset and center controls, and read-only generated latitude and longitude values.

When `enable_address_search` is on and the field is not read-only, a search box is shown. The box requests the Control Panel URL `gps/nominatim-search` with the query as a `q` parameter, after a 400 ms debounce and only once the query reaches the minimum length (`maps.nominatim.min_query_length`, default `3`). It expects a JSON response with a `results` list of `{ lat, lng, label }`. The add-on registers a handler for that URL, which fetches the results from a Nominatim service through an egress guard a host can replace; see [Address search endpoint](Address-search-endpoint.md). When the request fails, the box shows "Address search is unavailable right now. Try again shortly." Choosing a result drops the pin and stores its coordinates with the current zoom.

### Stored value

```yaml
map:
  lat: 34.7492719
  lng: -92.3198281
  zoom: 16
```

`lat` and `lng` are rounded to 7 decimal places; `zoom` is stored as an integer only when present and numeric. Both `lat` and `lng` must be numeric, otherwise the value is `null`. A legacy comma-separated string such as `34.7, -92.3` is accepted on read and write and converted to the array shape. The same normalization runs in `preProcess()`, `process()` and `augment()`.

### Validation

- `<handle>.lat`: `nullable`, `required_with:<handle>.lng`, and the `Latitude` rule (range `-90.0` to `90.0`).
- `<handle>.lng`: `nullable`, `required_with:<handle>.lat`, and the `Longitude` rule (range `-180.0` to `180.0`).

A half-coordinate is therefore rejected. Inside a grid, replicator or Bard set the pairing reads the row's own `lat` and `lng`, never a field of the same handle on the entry, so an empty row stays valid when the entry has a point of its own. See [Validation rules](Validation-rules.md).

## QuantitativeValue

A number, a range or a duration, shaped after schema.org's `QuantitativeValue`. Number mode stores a value, a minimum and a maximum, with an optional unit code and unit text; duration mode stores each of those as a set of time units.

- Handle: `quantitative_value` (derived from the class name; the class sets `$component = 'quantitative_value'`)
- Display title: read from `aether-fieldtypes::fieldtypes.quantitative_value.title` ("Quantitative Value"); categories `structured` and `number`; icon `calculator`; localizable
- Selectable in collection blueprints: yes. Selectable in form blueprints: no (the `Fieldtype` default)
- Form partial: none

Labels come from `resources/lang/en/fieldtypes.php` (64 lines under `quantitative_value.*`).

### Control Panel config options

Several options are shown only under the custom field conditions `selectionCount` and `selectionContains`, which the add-on's `cp.js` registers (see [Custom field conditions](#custom-field-conditions) below).

Section "Mode":

| Option | Type | Default | Effect |
| --- | --- | --- | --- |
| `mode` | radio: `number`, `duration` | `number` | Number stores numbers; duration stores time units. |
| `number_mode` | radio: `integer`, `float` | `integer` | How number mode casts values. Shown in number mode. |
| `unit_code_enabled` | toggle | `false` | Adds a Unit Code input (a UN/CEFACT Common Code or a URL). Shown in number mode. |
| `unit_code_required` | toggle | `false` | Requires the unit code when the field is required. Shown when the unit code is enabled. |
| `unit_text_enabled` | toggle | `false` | Adds a Unit Text input. Shown in number mode. |
| `unit_text_required` | toggle | `false` | Requires the unit text when the field is required. Shown when the unit text is enabled. |

Section "Components":

| Option | Type | Default | Effect |
| --- | --- | --- | --- |
| `major_components` | checkboxes: `value`, `min`, `max` | all three | Which components editors see. At least one is required. |
| `value_required`, `min_required`, `max_required` | toggle | `false` | Requires that component when the field is required. Each is shown when its component is selected. |
| `number_single_storage` | radio: `nested`, `flat` | `nested` | With one component in number mode, `flat` stores a scalar at the field root. Shown when exactly one component is selected (`custom selectionCount:equals,1`). |

Section "Duration units", shown in duration mode:

| Option | Type | Default | Effect |
| --- | --- | --- | --- |
| `duration_units` | checkboxes: `years`, `months`, `weeks`, `days`, `hours`, `minutes`, `seconds` | `years`, `months`, `days` | Which units editors see. At least one is required. |
| `unit_<unit>_required` | toggle | `false` | Requires that unit when the field is required. Each is shown when its unit is selected (`custom selectionContains:<unit>`). |
| `duration_single_unit_presentation` | radio: `nested` (grouped), `flat` (inline labels) | `nested` | With one unit, grouped shows Value, Min and Max sections and inline uses compact labels. The stored shape does not change. Shown when exactly one unit is selected. |

### Stored value

Number mode, nested (the default):

```yaml
size:
  value: 12
  min: 10
  max: 15
  unit_code: KGM
  unit_text: kilograms
```

Number mode with `number_single_storage: flat`, one component and no unit code or unit text stores the scalar alone (`size: 12`). Duration mode always nests the units under each component:

```yaml
experience:
  min:
    years: 2
    months: 6
```

Empty and `null` inputs are dropped, numbers are cast as integers or floats per `number_mode`, duration units are cast as integers, and unit code and unit text are trimmed.

### Augmented value

In duration mode, augmentation adds a virtual `total_years` under each enabled component, rounded to 2 decimal places (months count as twelfths, and weeks, days, hours, minutes and seconds use a 365.25-day year). It is not stored. `UAMSWeb\Aether\Fieldtypes\Support\QuantitativeValueDurationComputedsRegistrar` can add the same total to an entry's computed value for a collection and root field handle passed to its constructor; it registers nothing unless a host constructs it with those pairs.

### Validation

A component, unit, unit code or unit text is required only when the field itself is required and that part's own `*_required` toggle is on; otherwise it is `nullable`.

- Number mode, nested: `<handle>.<component>` is `integer` or `numeric` per `number_mode`; `<handle>.unit_code` and `<handle>.unit_text` are `string`.
- Number mode, flat: the field itself is `integer` or `numeric`.
- Duration mode: `<handle>.<component>.<unit>` is `integer`. The error label is the component and the unit, for example "Value (Years)".

### Custom field conditions

The add-on's `cp.js` registers two custom conditions for the config options above, under the names a blueprint uses after `custom`:

- `selectionCount:<operator>,<operand>[,<operand>]` compares how many options the target field holds. Operators: `gt`, `gte`, `lt`, `lte`, `equals` (`equal`, `eq`), `not` (`notequal`, `notequals`, `neq`) and `between` (inclusive). An operand is a number or another field's handle.
- `selectionContains:<option>` is true when the target field's selection includes the option.

Statamic keeps one function per condition name, so a host that registers the same name replaces the add-on's function.

## Assets

The Statamic Assets fieldtype with file type restrictions, file size limits and minimum image dimensions. It extends `Statamic\Fieldtypes\Assets\Assets`, so every core option (container, max files, folder, and so on) and the core icon are unchanged.

- Handle: `assets`
- Selectable in form blueprints: yes (inherited from the core fieldtype)
- Form partial: `resources/views/forms/fields/assets.antlers.html` (renders the shared `files` partial)

### Control Panel config options added

In a new `File Restrictions` section:

| Name | Type | Default | Effect |
| --- | --- | --- | --- |
| `file_type_restrictions` | radio | `all` | `all`, `mime_types` (specific types) or `mime_categories` (type categories). |
| `mime_types` | multiple select (preset `mime_types`) | unset | Allowed MIME types; shown when `file_type_restrictions` is `mime_types`. |
| `mime_categories` | multiple select (preset `mime_categories`) | unset | Allowed categories such as `image`; shown when `file_type_restrictions` is `mime_categories`. |
| `min_file_size` | float | unset | Minimum size per file, in megabytes. |
| `max_file_size` | float | unset | Maximum size per file, in megabytes. |
| `min_width` | integer | unset | Minimum image width in pixels; shown when `file_type_restrictions` is not `all`. |
| `min_height` | integer | unset | Minimum image height in pixels; shown when `file_type_restrictions` is not `all`. |

### Validation and enforcement

- `rules()` adds one asset-aware rule, `AssetMinimumDimensions`, when `min_width` or `min_height` is above zero and the field is restricted to images only (every allowed category is `image`, or every allowed MIME type starts with `image/`). It reads the dimensions stored in asset metadata, and an asset whose dimensions could not be measured is skipped rather than rejected. See [Validation rules](Validation-rules.md).
- `getValidationRules()` builds Statamic core's asset-aware rules for the type and size settings: `MimetypesRule` for the MIME types, `MimesRule` for the extensions of the listed categories, and `MinRule` and `MaxRule` for the size bounds. `rules()` returns them, so a selection that holds an asset outside the configured types, or outside the size bounds, fails validation. Each rule reads the selected asset's stored MIME type, extension or size. Size bounds are decimal megabytes (1 MB = 1,000,000 bytes), passed to core's rules as the equivalent KiB value, and a bound of zero or less counts as unset. No Laravel string upload rule is added, because those would reject an array of asset references.
- `config()` adds query scopes to the field config, which the Control Panel's asset browser reads, so it can filter: `assets_by_file_type` plus encoded `assets_by_file_type_<category-or-mime-case>` handles when types are restricted, and `assets_by_file_size` plus encoded `assets_by_file_size_min_<bytes>` and `assets_by_file_size_max_<bytes>` handles (1 MB = 1,000,000 bytes) when a size bound is set. Both handles resolve to scope classes: `AssetsByFileSize` (`src/Scopes/AssetsByFileSize.php`) and `AssetsByFileType` (`src/Scopes/AssetsByFileType.php`). `AssetsByFileType` keeps an asset when its MIME type belongs to any encoded category or equals any encoded MIME type, and does nothing when no handle names a known type.
- `getAcceptAttribute()` builds an `accept` string (MIME types, or `<category>/*`, comma-separated, or `null` when no types are restricted). `extraRenderableFieldData()` passes it to the public form as `accept_attribute`, and `files.antlers.html` (which `assets.antlers.html` renders) outputs it as the file input's `accept` attribute. The attribute narrows the browser's file picker and enforces nothing; the validation rules above do.
- The fieldtype adds no setting for email attachments. When an email in a form's settings has `attachments` enabled, Statamic attaches the files from every `assets` and `files` field to it.

```yaml
-
  handle: photos
  field:
    type: assets
    container: images
    file_type_restrictions: mime_categories
    mime_categories:
      - image
    min_width: 800
    min_height: 600
```

## Audio

Stores a media URL and previews it in the Control Panel with a native `<audio controls>` element. Direct file URLs only; there is no embed or iframe support.

- Handle: `audio` (new, additive)
- Extends: `Statamic\Fieldtypes\Video`; adds the keywords `audio`, `sound`, `music`, `mp3`, `podcast`, the icon `media-music-notes` and the Vue component `custom_audio`
- Selectable in form blueprints: no (the inherited default)
- Form partial: none
- Config options: those of the core Video fieldtype (`Placeholder` in the `Appearance` section and `Default Value` in the `Data & Format` section, both text); the add-on adds none.
- Stored value: the URL string, as the core Video fieldtype stores it.

## Video

Statamic's `video` handle, with the Control Panel preview replaced by a native `<video>` element for direct file URLs instead of an iframe.

- Handle: `video` (supersedes the core fieldtype of the same handle)
- Extends: `Statamic\Fieldtypes\Video`; the only override is the Vue component `custom_video`
- Selectable in form blueprints: no (the inherited default)
- Form partial: none
- Config options, stored value and validation: those of the core Video fieldtype (`Placeholder`, `Default Value`); the PHP is otherwise unchanged.

## Signature

A drawn signature captured on a canvas on public forms, with an accessible typed-name alternative.

- Handle: `signature`
- Selectable in form blueprints: yes
- Form partial: `resources/views/forms/fields/signature.antlers.html`
- Config options: none beyond the core options (the add-on's own option list is empty; a block of width, color and pen options is commented out in the source). A default value is not offered (`$defaultable = false`).

### Stored value and validation

With `visibility: read_only` the form shows the stored signature (the image of a drawn one, the text of a typed one) with no canvas, no Clear button and no typed-name fields, and the hidden input posts the stored value unchanged.

A string. In draw mode the form's hidden input carries a base64 PNG data URL; in type mode it carries the typed full name, which `process()` also accepts. `process()` and `preProcess()` convert `''` and `null` to `null` and otherwise return the value unchanged. The add-on adds no validation rule; a required empty signature is caught by the form's `required` rule because the value becomes `null`.

## Replicator

Statamic's Replicator with a form-blueprint option, a minimum number of sets and "at least one enabled set" validation. It extends `Statamic\Fieldtypes\Replicator` and uses the `ConfigSectionWrapper` trait.

- Handle: `replicator`
- Selectable in form blueprints: yes (the core default is no)
- Form partial: `resources/views/forms/fields/replicator.antlers.html`

### Control Panel config options added

| Name | Type | Default | Effect |
| --- | --- | --- | --- |
| `min_sets` | integer | unset | Minimum Sets. Added to the `Boundaries & Limits` section. Counts all sets, disabled ones included. |

### Validation

- `ReplicatorRequireAtLeastOneEnabledSet` is added when the field's `validate` config holds any `required*` rule (`required`, `required_if`, `required_unless`, `required_with`, and so on). It fails with "At least one set must be enabled." unless a set exists whose `enabled` is not `false`. It runs only when the field is required for the current request, so `sometimes` with an unmet condition skips it.
- `ReplicatorMinSets` is added when `min_sets` is above zero. It fails with "At least one set is required." (for 1) or "At least :min sets are required." when fewer sets are present, and only when the field is also required for the request.

See [Validation rules](Validation-rules.md).

### Public forms need the `alpine_csp` JS driver

On a public form the replicator works only with the `alpine_csp` JS driver of `uams-web/aether-alpine-csp-forms` (`js="alpine_csp"`), or its `alpine_precognition_csp` driver, which renders the same way. Each set has its own Alpine scope holding the set's values by subfield handle, and those drivers bind each subfield's `x-model` to its bare handle in that scope. Statamic's own `alpine` driver binds `x-model.fill="<handle>[<index>][<subfield>]"` instead, which Alpine reads as an expression that finds nothing, so a re-rendered set shows its fields empty and posts them empty. With no JS driver the set's fields are not shown at all, because they sit inside `<template x-if>`, and sets cannot be added or removed.

### Read-only

With `visibility: read_only` the form shows the sets with no Add or Remove buttons and no blank set templates, and each set's Enabled switch is shown disabled. Each set still posts whether it was enabled, so a read-only field never switches a set off. The fields inside a set keep their own `visibility`.

### Value handling and form rendering

`process()` and `preProcessValidatable()` coerce each row's `enabled` to a boolean (`'0'`, `'false'`, `'no'`, `'off'` and the empty string become `false`), because a public form posts it as a string. For public forms, `preProcessTagRenderable()` supplies `replicator_rows` (existing or old-input rows), `replicator_set_templates` (one blank template per set type), `replicator_min_sets` and `replicator_index_token` to the partial. Subfield inputs post as `<handle>[<index>][<subfield>]`. The index placeholder is `REPLICATORSETINDEX` for a top-level replicator and `REPLICATOR-NESTED-<depth>-INDEX` for a replicator nested inside another's set.

## Section

Statamic's Section fieldtype (a heading with instructions that groups the fields after it), made available in form blueprints.

- Handle: `section`
- Extends: `Statamic\Fieldtypes\Section`; the only change is `$selectableInForms = true`
- Form partial: `resources/views/forms/fields/section.antlers.html` (renders the display as an `h3` and the instructions as small text; no input, no submitted value)
- Config options and stored value: those of the core fieldtype. The core class is not selectable in collection blueprints (`$selectable = false`).

## Subsection

A divider that separates blocks of content within a Control Panel panel. It is the add-on's replacement for the core Section, which Statamic 6 deprecates and plans to remove in Statamic 7, as the class docblock states.

- Handle: `subsection`
- Display title: `Subsection`; category `special`; icon `fieldtype-section`; Vue component `subsection`
- Not localizable, not validatable, no default value (`$localizable`, `$validatable` and `$defaultable` are all `false`)
- Selectable in form blueprints: no (the inherited default)
- Form partial: none
- Config options and stored value: none defined. The add-on uses it internally to group options in config panels (the `type: subsection` entries in the Address, Name and Assets option lists).

## Html

Statamic's Html fieldtype: blueprint-authored markup shown as content, with no input.

- Handle: `html`
- Extends: `Statamic\Fieldtypes\Html`; the only change is `$selectableInForms = false`
- Form partial: `resources/views/forms/fields/html.antlers.html` (emits the `html` config value raw inside a `form-html` div)
- Config options: those of the core fieldtype (`html` as a code field, and a `sanitize` toggle that defaults to `true`).

The docblock explains why it is hidden from form blueprints: the partial outputs the value unescaped, so offering it to the non-admin `form_editor` role would allow stored cross-site scripting on public forms. A blueprint edited directly can still use it. The partial's own comment names a `vendor/statamic/forms/fields.antlers.html` wrapper for the label handling, and the class docblock gives the partial path as `resources/views/vendor/statamic/forms/fields/html.antlers.html`; the file in this release is at the path listed above.

## Product

A product for public forms, either a single base-priced item with a quantity or a choice among priced options.

- Handle: `product`
- Selectable in collection blueprints: yes. Selectable in form blueprints: yes. No category (`$categories = []`); icon `shopping-store`
- Form partial: `resources/views/forms/fields/product.antlers.html`

### Control Panel config options

In a `Product Options` section:

| Name | Type | Default | Effect |
| --- | --- | --- | --- |
| `selection_type` | radio | `single` | `single` (Single Product) or `multiple` (Multiple Product Choices). Required. |
| `price` | currency | unset | Base price. Shown and required when `selection_type` is `single`; excluded otherwise. |
| `disable_quantity` | toggle | `false` | Fixes the quantity at one. Shown when `selection_type` is `single`. |
| `options` | grid (stacked, "Add Product") | unset | Choices for `multiple`: `key` (text, required), `label` (text, optional) and `price` (currency, required). Required when `selection_type` is `multiple`; excluded otherwise. |

### Stored value

`process()` returns `null` unless something was ordered. Otherwise it returns a map recomputed on the server from the field config, not from the submitted `line_total`:

| Key | `single` | `multiple` |
| --- | --- | --- |
| `selection_type` | `single` | `multiple` |
| `key` | the field handle | the chosen option key |
| `label` | the field display | the option label, falling back to the key |
| `quantity` | the submitted quantity, or `1` when `disable_quantity` is on | the submitted quantity, `1` when missing |
| `price` | the configured base price | the chosen option's price |
| `line_total` | `price * quantity`, rounded to 2 decimals | same |

A missing, zero or negative quantity, a missing key, or a key that is not one of the configured options yields `null`.

### Validation and form rendering

The fieldtype adds no validation rule of its own. `extraRenderableFieldData()` supplies `formatted_price` (the base price as a U.S. dollar string, with the minus sign before the `$` for negatives) and `product_options` (each option with `key`, `label`, a numeric `price` and a `formatted_price`) to the partial. The partial's hooks drive `product-pricing-engine.js`, which writes a hidden `line_total` and fires `product:price-changed` for the [Total](#total) field.

```yaml
-
  handle: registration
  field:
    type: product
    display: Registration
    selection_type: single
    price: 25
    disable_quantity: true
```

## Total

A read-only running order total for public forms, summing the line totals written by [Product](#product) fields (and by `option` fields, which are documented on another page).

- Handle: `total`
- Selectable in collection blueprints: yes. Selectable in form blueprints: yes. No category; icon `money-bag-dollar`
- Form partial: `resources/views/forms/fields/total.antlers.html`

### Control Panel config options

| Name | Type | Default | Effect |
| --- | --- | --- | --- |
| `prefix` | text | `Total` | Amount Prefix: text shown before the computed total. |

### Stored value

`process()` stores the submitted value as a plain string with two decimals (for example `25.00`), or `null` when it is not numeric. The value is computed in the browser by `total-pricing-engine.js` and is advisory: the authoritative per-line totals are recomputed by the Product and Option fieldtypes on the server. The fieldtype adds no validation rule.
