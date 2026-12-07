import { parsePhoneNumberFromString, AsYouType } from 'libphonenumber-js';

/**
 * What the Control Panel phone field shows, and what it stores, for a field
 * configuration. `PhoneFieldtype.vue` calls both; they live here so the
 * repository's Node Vitest setup can pin them without mounting the component.
 *
 * Config keys read: `parse_as_phone` (only `false` turns parsing off),
 * `country` (defaults to `US`) and `autocomplete` (defaults to `tel-national`).
 */

/**
 * Whether the configuration parses the value as a phone number.
 *
 * @param  {object}  config  The field's effective configuration.
 * @return {boolean}
 */
function parsesAsPhone(config) {
    return config.parse_as_phone !== false;
}

/**
 * The region an input without a country code is read in.
 *
 * @param  {object}  config  The field's effective configuration.
 * @return {string}
 */
function regionOf(config) {
    return config.country || 'US';
}

/**
 * Format a value for display in the field.
 *
 * A value that parses is shown in national format under `tel-national` and in
 * international format under any other `autocomplete`. A value that does not
 * parse is passed through `AsYouType`, and with `parse_as_phone: false` the
 * value is shown as it is.
 *
 * @param  {string|null|undefined}  value   The stored or typed value.
 * @param  {object}                 config  The field's effective configuration.
 * @return {string}
 */
export function phoneDisplayValue(value, config) {
    if (!value) {
        return '';
    }

    if (!parsesAsPhone(config)) {
        return value;
    }

    const country = regionOf(config);
    const autocomplete = config.autocomplete || 'tel-national';
    const phone = parsePhoneNumberFromString(value, country);

    if (!phone) {
        return new AsYouType(country).input(value);
    }

    return autocomplete === 'tel-national' ? phone.formatNational() : phone.formatInternational();
}

/**
 * The value the field stores for what was typed.
 *
 * Input that parses is stored as its E.164 number; input that does not parse,
 * and any input with `parse_as_phone: false`, is stored as typed.
 *
 * @param  {string}  input   What was typed.
 * @param  {object}  config  The field's effective configuration.
 * @return {string}
 */
export function phoneStoredValue(input, config) {
    if (!parsesAsPhone(config)) {
        return input;
    }

    const phone = parsePhoneNumberFromString(input, regionOf(config));

    return phone ? phone.number : input;
}
