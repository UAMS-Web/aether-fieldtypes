// @vitest-environment jsdom

import { afterEach, beforeEach, describe, expect, it } from 'vitest';

import { registerOptionPricingEngine } from './option-pricing-engine.js';
import { registerProductPricingEngine } from './product-pricing-engine.js';
import { registerTotalPricingEngine } from './total-pricing-engine.js';

// The subtotals and the total become live regions, after which a screen reader reads each write to their text.
// These tests count the writes.

/** The recorders `record()` started, disconnected after each test. */
let recorders = [];

/**
 * Record the writes to an element's text.
 *
 * @param {string} selector
 * @returns {() => number} The number of writes since the last call.
 */
function record(selector) {
	const recorder = new MutationObserver(() => {});
	recorder.observe(document.querySelector(selector), { childList: true, characterData: true, subtree: true });
	recorders.push(recorder);

	return () => recorder.takeRecords().length;
}

beforeEach(async () => {
	document.body.innerHTML = `
		<form>
			<div data-product-field data-product-mode="single">
				<p data-product-single-price data-price="5"></p>
				<input data-product-quantity value="1">
				<input data-product-line-total-input>
				<p aria-atomic="true"><span data-product-line-total-text>0.00</span></p>
			</div>
			<div data-option-field data-option-mode="checkbox">
				<input type="checkbox" data-option-input data-price="2" id="two">
				<input type="checkbox" data-option-input data-price="0" id="free">
				<input data-option-line-total-input data-product-line-total-input>
				<p aria-atomic="true"><span data-option-line-total-text>0.00</span></p>
			</div>
			<div data-total-field>
				<p aria-atomic="true"><span data-total-display-text>0.00</span></p>
				<input data-total-input>
			</div>
		</form>`;

	// The engines bind once Alpine has started; a page with no `x-data` has nothing to wait for
	window.Alpine = {};
	registerProductPricingEngine();
	registerOptionPricingEngine();
	registerTotalPricingEngine();
	await new Promise((resolve) => { setTimeout(resolve); });
});

afterEach(() => {
	recorders.forEach((recorder) => recorder.disconnect());
	recorders = [];
	delete window.Alpine;
});

describe('pricing live regions', () => {
	const regions = () => Array.from(document.querySelectorAll('[aria-atomic]')).map((region) => region.getAttribute('aria-live'));

	it('has written every amount before any of them is a live region', () => {
		expect(document.querySelector('[data-product-line-total-text]').textContent).toBe('$5.00');
		expect(document.querySelector('[data-option-line-total-text]').textContent).toBe('$0.00');
		expect(document.querySelector('[data-total-display-text]').textContent).toBe('$5.00');
		expect(regions()).toEqual([null, null, null]);
	});

	it('stays quiet through a change no visitor made', () => {
		const quantity = document.querySelector('[data-product-quantity]');
		quantity.value = '2';
		quantity.dispatchEvent(new Event('input', { bubbles: true }));

		expect(document.querySelector('[data-total-display-text]').textContent).toBe('$10.00');
		expect(regions()).toEqual([null, null, null]);
	});

	it.each(['focusin', 'pointerdown', 'click'])('turns every region on at the first %s in the form, before anything changes', (type) => {
		const total = record('[data-total-display-text]');
		document.querySelector('[data-product-quantity]').dispatchEvent(new Event(type, { bubbles: true }));

		expect(regions()).toEqual(['polite', 'polite', 'polite']);
		expect(total()).toBe(0);
	});

	it('writes a changed product subtotal and total once, although typing fires two events', () => {
		const subtotal = record('[data-product-line-total-text]');
		const total = record('[data-total-display-text]');
		const quantity = document.querySelector('[data-product-quantity]');

		quantity.value = '3';
		quantity.dispatchEvent(new Event('input', { bubbles: true }));
		expect(document.querySelector('[data-product-line-total-text]').textContent).toBe('$15.00');
		expect(document.querySelector('[data-total-display-text]').textContent).toBe('$15.00');
		expect(subtotal()).toBeGreaterThan(0);
		expect(total()).toBeGreaterThan(0);

		quantity.dispatchEvent(new Event('change', { bubbles: true }));
		expect(subtotal()).toBe(0);
		expect(total()).toBe(0);
	});

	it('writes an option subtotal only for a choice that changes it', () => {
		const subtotal = record('[data-option-line-total-text]');

		document.querySelector('#two').click();
		expect(document.querySelector('[data-option-line-total-text]').textContent).toBe('$2.00');
		expect(subtotal()).toBeGreaterThan(0);

		document.querySelector('#free').click();
		expect(subtotal()).toBe(0);
	});
});
