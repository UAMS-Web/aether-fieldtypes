# Custom Assets Fieldtype

## Overview

The custom Assets fieldtype extends Statamic's base Assets fieldtype to add file type, file size and minimum image dimension restrictions. This fieldtype provides all the standard asset management features while adding configuration options to restrict the files a selection may hold.

## Features

- **Full Asset Management**: Inherits all functionality from Statamic's base Assets fieldtype
- **File Type Restrictions**: Configurable options to restrict allowed file types by MIME types or categories
- **File Size Restrictions**: Configurable minimum and maximum file size limits with automatic validation
- **Query Scopes**: When file type restrictions are set, the field adds the `assets_by_file_type` query scope and params so the asset browser can filter by type when scope params are passed (e.g. by a future Statamic mechanism). Until then, only server-side validation applies for the browser.
- **Form Integration**: Works in form blueprints; whether a form email attaches the uploaded files is the form's own `attachments` email setting, which Statamic applies to every assets field

## Configuration

### File Type Restrictions

The fieldtype adds file type restriction controls in a new "File Type Restrictions" section of the field configuration:

#### File Type Restrictions Radio Button
- **Display Name**: "File Type Restrictions"
- **Type**: Radio
- **Default**: "Allow all file types"
- **Options**:
  - "Allow all file types" (`all`) - No restrictions
  - "Specify allowed file types" (`mime_types`) - Restrict by specific MIME types
  - "Specify allowed file type categories" (`mime_categories`) - Restrict by MIME type categories

#### Allowed File Types (when "Specify allowed file types" is selected)
- **Display Name**: "Allowed File Types"
- **Type**: Select (with preset)
- **Preset**: `mime_types`
- **Multiple**: `true`
- **Clearable**: `true`
- **Instructions**: "Select the specific file types that are allowed."

#### Allowed File Type Categories (when "Specify allowed file type categories" is selected)
- **Display Name**: "Allowed File Type Categories"
- **Type**: Select (with preset)
- **Preset**: `mime_categories`
- **Multiple**: `true`
- **Clearable**: `true`
- **Instructions**: "Select the file type categories that are allowed."

#### File Size Restrictions
The fieldtype adds file size restriction controls in the "File Restrictions" section:

##### Minimum File Size
- **Display Name**: "Minimum File Size (MB)"
- **Type**: Float
- **Instructions**: "Set the minimum file size limit for each file uploaded."

##### Maximum File Size
- **Display Name**: "Maximum File Size (MB)"
- **Type**: Float
- **Instructions**: "Set the maximum file size limit for each file uploaded."

**Note**: File sizes are specified in megabytes (MB) and are validated by core's asset-aware size rules. Both fields are optional - you can set only minimum, only maximum, or both values.

## Usage

### In Blueprints

When creating a blueprint, you can use the custom Assets fieldtype, which adds the "File Restrictions" section in every blueprint context.

### In Forms

When this fieldtype is used in a form:

1. The file restrictions validate the submitted files
2. When an email in the form's settings has "Attachments" enabled, Statamic attaches the files from every assets field to it; there is no per-field setting

### Example Blueprint Configuration

#### Basic Configuration
```yaml
fields:
  -
    handle: documents
    field:
      type: assets
      display: Documents
      instructions: Upload up to five documents
      config:
        container: files
        max_files: 5
```

#### With File Type Restrictions
```yaml
fields:
  -
    handle: images
    field:
      type: assets
      display: Images
      instructions: Upload image files only
      config:
        container: images
        max_files: 10
        file_type_restrictions: mime_categories
        mime_categories:
          - image
```

#### With Specific MIME Types
```yaml
fields:
  -
    handle: documents
    field:
      type: assets
      display: Documents
      instructions: Upload PDF and Word documents only
      config:
        container: files
        max_files: 5
        file_type_restrictions: mime_types
        mime_types:
          - application/pdf
          - application/msword
          - application/vnd.openxmlformats-officedocument.wordprocessingml.document
```

#### With File Size Restrictions
```yaml
fields:
  -
    handle: images
    field:
      type: assets
      display: Images
      instructions: Upload images between 1MB and 10MB
      config:
        container: images
        max_files: 10
        min_file_size: 1.0
        max_file_size: 10.0
```

#### With File Type and Size Restrictions
```yaml
fields:
  -
    handle: documents
    field:
      type: assets
      display: Documents
      instructions: Upload PDF documents between 0.5MB and 5MB
      config:
        container: files
        max_files: 5
        file_type_restrictions: mime_types
        mime_types:
          - application/pdf
        min_file_size: 0.5
        max_file_size: 5.0
```

## Technical Details

### Class Structure

- **Namespace**: `App\Fieldtypes`
- **Base Class**: `Statamic\Fieldtypes\Assets\Assets`
- **Traits Used**: `FieldtypeValidationRules`

### Method Overrides

The fieldtype overrides several methods to add functionality:

#### `configFieldItems()`
Appends a "File Restrictions" section holding the file type, file size and minimum image dimension controls after the core sections, and leaves the core sections as core builds them.

#### `getValidationRules()`
Generates Laravel validation rules based on the file type restrictions and file size restrictions:
- For `mime_types`: Adds core's `MimetypesRule`
- For `mime_categories`: Adds core's `MimetypesRule` and `MimesRule`
- For file size restrictions:
  - If `min_file_size` is set: Adds core's `MinRule`
  - If `max_file_size` is set: Adds core's `MaxRule`
- These are asset-aware rules: they read each selected asset's MIME type, extension or size, and `rules()` returns them
- File sizes are decimal megabytes (1 MB = 1,000,000 bytes), converted to the KiB value core compares against; a bound of zero or less is unset

#### `getAcceptAttribute()`
Generates the HTML `accept` attribute value from file type restrictions: the MIME types, or `<category>/*` for each category, comma-separated, or `null` when no types are restricted. `extraRenderableFieldData()` passes it to the public form as `accept_attribute`, and `files.antlers.html` (which `assets.antlers.html` renders) outputs it as the file input's `accept` attribute, so the browser's file picker narrows to the allowed types. The CP uses Statamic’s core Assets fieldtype and does not use this for the upload input.

#### `preload()`
Adds the full config to preload. When file type restrictions are set, merges `query_scopes` to include `assets_by_file_type` and adds `query_scope_params` (categories for mime_categories, mime_types for mime_types) so the asset browser can filter when scope params are passed. Does not add `accept` to config (no consumer in the CP).

### MIME Type Integration

The fieldtype integrates with the `UAMSWeb\Aether\Enums\MimeType` enum to:
- Find MIME types by categories using `MimeType::findByCategories()`
- Generate validation rules and accept attributes based on selected MIME types and categories

### Testing

The fieldtype includes comprehensive unit tests that verify:
- The file type restriction configuration fields are properly added
- The file size restriction configuration fields are properly added
- The core sections are left as core builds them, with no attach-to-email setting in any blueprint context
- The fieldtype correctly extends the base Assets fieldtype
- Validation rules are generated correctly for different restriction types
- File size validation rules are generated correctly for different size configurations
- Accept attributes are generated correctly for browser file filtering
- MIME type enum integration works correctly

## Dependencies

- Statamic CMS
- Laravel Framework
- `UAMSWeb\Aether\Fieldtypes\Traits\FieldtypeValidationRules` trait
- `UAMSWeb\Aether\Enums\MimeType` enum

## Notes

- This fieldtype is designed to work with Statamic's form system
- File type restrictions are enforced on the backend via Laravel validation. The CP uses Statamic’s core Assets fieldtype; there is no `accept` on the CP upload input or client-side drag-drop validation. The public form's file input carries `accept`, which narrows the browser's file picker but enforces nothing. The asset browser can filter by type when the `assets_by_file_type` scope receives params (e.g. when Statamic or another mechanism passes them).
- File size restrictions are enforced through Laravel validation on the backend
- The fieldtype maintains full compatibility with all existing Assets fieldtype features
- File type and size restrictions are available in all blueprint contexts (collections, taxonomies, forms, etc.)
- File sizes are specified in megabytes (MB) in the configuration but are validated by core's asset-aware size rules, as decimal megabytes
