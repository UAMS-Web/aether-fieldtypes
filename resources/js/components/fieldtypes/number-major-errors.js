/**
 * The error state and the messages to print under one number component's input.
 *
 * Flat storage puts the rule on the field's own handle, and the Control Panel already prints the
 * field's own messages under the field. So a flat input takes the error state only, and a nested
 * input prints the messages of its own component.
 *
 * @param {(dotSuffix?: string) => string[]} errs Messages for a dotted suffix under the field handle; '' is the handle itself.
 * @param {string} major The component, such as "value" or "min".
 * @param {boolean} flat Whether the field stores its one number at the field's root.
 * @returns {{ invalid: boolean, messages: string[] }}
 */
export function numberMajorErrors(errs, major, flat) {
	const list = flat ? errs('') : errs(major);

	return { invalid: list.length > 0, messages: flat ? [] : list };
}
