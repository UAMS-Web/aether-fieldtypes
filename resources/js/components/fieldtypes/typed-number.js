/**
 * The value to keep for text typed into a number input.
 *
 * The text becomes a number only when the whole text is that number. Anything
 * else is kept as typed, so a half-typed decimal survives and the server rule
 * can report a value that is not a number instead of saving a different one.
 *
 * @param {*} raw The input's value.
 * @param {boolean} allowsDecimals Whether the field takes a float.
 * @returns {number|string}
 */
export function typedNumber(raw, allowsDecimals) {
	const text = String(raw);
	const number = Number(text);
	const fits = allowsDecimals ? Number.isFinite(number) : Number.isInteger(number);

	return fits && String(number) === text ? number : text;
}
