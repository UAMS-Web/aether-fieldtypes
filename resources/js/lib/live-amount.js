/**
 * Announce changes to a pricing amount, from the visitor's first contact with the form on.
 *
 * Each engine writes its amount once when the page loads, so a live region in the markup would have
 * every amount read out before anyone has done anything. The region is therefore turned on by the
 * first focus, press or click in the form. Each of those comes before the change it leads to, so the
 * first change is announced too.
 */

/** The events that show a visitor has started on the form. */
const FIRST_CONTACT = ['focusin', 'pointerdown', 'click'];

/**
 * Call it after the amount's first write.
 *
 * @param {?HTMLElement} form
 * @param {?HTMLElement} text  The element holding the amount, inside the `aria-atomic` element to announce.
 */
export function announceAmount(form, text) {
	const region = text?.closest('[aria-atomic]');
	if (!form || !region) return;

	const turnOn = () => {
		FIRST_CONTACT.forEach((type) => form.removeEventListener(type, turnOn, true));
		region.setAttribute('aria-live', 'polite');
	};

	FIRST_CONTACT.forEach((type) => form.addEventListener(type, turnOn, true));
}
