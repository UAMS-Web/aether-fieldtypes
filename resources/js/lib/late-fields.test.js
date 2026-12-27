// @vitest-environment jsdom

import Alpine from '@alpinejs/csp';
import { afterEach, beforeAll, beforeEach, describe, expect, it } from 'vitest';

import { registerCalculationEngine } from './calculation-engine.js';
import { registerOptionPricingEngine } from './option-pricing-engine.js';
import { registerProductPricingEngine } from './product-pricing-engine.js';
import { registerTotalPricingEngine } from './total-pricing-engine.js';

/**
 * The engines against the real `@alpinejs/csp` build, on a form where a condition shows a field after
 * the page has loaded. `<template x-if>` adds the field's element to the page when the condition is
 * met, and makes a new element each time it is shown again. The engines used to look for their elements
 * once, so a field shown later never computed.
 *
 * The scope counts each write to `out`, so a formula that runs for a hidden field's old element as well
 * as its new one shows as two writes for one change.
 */

/** Every value written to the calculated `out` field, in order. */
let writes = [];

beforeAll(() => {
	window.Alpine = Alpine;
	Alpine.data('lateForm', () => ({
		show: false,
		qty: '3',
		stored: '',
		get out() {
			return this.stored;
		},
		set out(value) {
			writes.push(value);
			this.stored = value;
		},
	}));
	Alpine.start();

	registerCalculationEngine();
	registerProductPricingEngine();
	registerOptionPricingEngine();
	registerTotalPricingEngine();
});

beforeEach(() => {
	writes = [];
});

afterEach(async () => {
	document.body.innerHTML = '';
	await settle();
});

/** Let Alpine, the engines and the page watcher finish what a change started. */
function settle() {
	return new Promise((resolve) => {
		setTimeout(resolve, 20);
	});
}

/**
 * Put a form on the page, start Alpine on it and wait for the engines.
 *
 * @param {string} fields
 * @returns {Promise<Record<string, *>>} The form's reactive scope.
 */
async function mount(fields) {
	document.body.innerHTML = `<form x-data="lateForm"><input name="qty" x-model="qty">${fields}</form>`;
	const form = document.querySelector('form');
	Alpine.initTree(form);
	await settle();

	return Alpine.$data(form);
}

const CALCULATED = `
	<input name="out" x-model="out" readonly
		data-calculation-type="text" data-calculation-decimals="0" data-calculation-formula="Qty [qty]">`;

describe('a calculated field a condition shows later', () => {
	const lateField = `<template x-if="show">${CALCULATED}</template>`;
	const out = () => document.querySelector('[name="out"]');

	it('has no input until the condition is met', async () => {
		await mount(lateField);

		expect(out()).toBeNull();
		expect(writes).toEqual([]);
	});

	it('computes at once when it is shown', async () => {
		const scope = await mount(lateField);

		scope.show = true;
		await settle();

		expect(out().value).toBe('Qty 3');
		expect(writes).toEqual(['Qty 3']);
	});

	it('computes again when a value it depends on changes', async () => {
		const scope = await mount(lateField);
		scope.show = true;
		await settle();

		scope.qty = '4';
		await settle();

		expect(out().value).toBe('Qty 4');
		expect(writes).toEqual(['Qty 3', 'Qty 4']);
	});

	it('computes when it is hidden and shown again, and runs its formula once per change', async () => {
		const scope = await mount(lateField);
		scope.show = true;
		await settle();
		scope.show = false;
		await settle();
		scope.show = true;
		await settle();
		expect(out().value).toBe('Qty 3');

		writes = [];
		scope.qty = '5';
		await settle();

		expect(out().value).toBe('Qty 5');
		expect(writes).toEqual(['Qty 5']);
	});

	it('is not bound twice when it was on the page from the start', async () => {
		const scope = await mount(CALCULATED);
		expect(writes).toEqual(['Qty 3']);

		// An unrelated insertion wakes the page watcher, and a host may call the engine's bind() too
		document.querySelector('form').insertAdjacentHTML('beforeend', '<p>later</p>');
		registerCalculationEngine()();
		await settle();

		writes = [];
		scope.qty = '6';
		await settle();

		expect(writes).toEqual(['Qty 6']);
	});
});

describe('a price field a condition shows later', () => {
	const total = `
		<div data-total-field>
			<p aria-atomic="true"><span data-total-display-text>0.00</span></p>
			<input data-total-input>
		</div>`;

	const product = `
		<template x-if="show">
			<div data-product-field data-product-mode="single">
				<p data-product-single-price data-price="5"></p>
				<input data-product-quantity value="2">
				<input data-product-line-total-input>
				<p aria-atomic="true"><span data-product-line-total-text>0.00</span></p>
			</div>
		</template>`;

	const option = `
		<template x-if="show">
			<div data-option-field data-option-mode="checkbox">
				<input type="checkbox" data-option-input data-price="7" checked>
				<input data-option-line-total-input data-product-line-total-input>
				<p aria-atomic="true"><span data-option-line-total-text>0.00</span></p>
			</div>
		</template>`;

	const totalText = () => document.querySelector('[data-total-display-text]').textContent;
	const totalValue = () => document.querySelector('[data-total-input]').value;

	it('counts in the form total once it is shown, and stops counting when it is hidden', async () => {
		const scope = await mount(product + total);
		expect(totalText()).toBe('$0.00');

		scope.show = true;
		await settle();
		expect(totalText()).toBe('$10.00');
		expect(totalValue()).toBe('10.00');

		scope.show = false;
		await settle();
		expect(totalText()).toBe('$0.00');
		expect(totalValue()).toBe('0.00');

		scope.show = true;
		await settle();
		expect(totalText()).toBe('$10.00');
	});

	it('follows its quantity after it is shown again', async () => {
		const scope = await mount(product + total);
		scope.show = true;
		await settle();
		scope.show = false;
		await settle();
		scope.show = true;
		await settle();

		const quantity = document.querySelector('[data-product-quantity]');
		quantity.value = '3';
		quantity.dispatchEvent(new Event('input', { bubbles: true }));

		expect(totalText()).toBe('$15.00');
	});

	it('counts an option field the same way', async () => {
		const scope = await mount(option + total);

		scope.show = true;
		await settle();
		expect(totalText()).toBe('$7.00');

		scope.show = false;
		await settle();
		expect(totalText()).toBe('$0.00');
	});

	it('totals fields on the page and fields shown later together', async () => {
		const scope = await mount(
			`<div data-product-field data-product-mode="single">
				<p data-product-single-price data-price="1"></p>
				<input data-product-quantity value="1">
				<input data-product-line-total-input>
				<p aria-atomic="true"><span data-product-line-total-text>0.00</span></p>
			</div>${option}${total}`,
		);
		expect(totalText()).toBe('$1.00');

		scope.show = true;
		await settle();
		expect(totalText()).toBe('$8.00');

		scope.show = false;
		await settle();
		expect(totalText()).toBe('$1.00');
	});
});

describe('a total field a condition shows later', () => {
	it('totals the fields on the page, and is totaled by its new element alone when shown again', async () => {
		const scope = await mount(`
			<div data-product-field data-product-mode="single">
				<p data-product-single-price data-price="4"></p>
				<input data-product-quantity value="1">
				<input data-product-line-total-input>
				<p aria-atomic="true"><span data-product-line-total-text>0.00</span></p>
			</div>
			<template x-if="show">
				<div data-total-field>
					<p aria-atomic="true"><span data-total-display-text>0.00</span></p>
					<input data-total-input>
				</div>
			</template>`);

		scope.show = true;
		await settle();
		expect(document.querySelector('[data-total-display-text]').textContent).toBe('$4.00');

		scope.show = false;
		await settle();
		scope.show = true;
		await settle();

		const quantity = document.querySelector('[data-product-quantity]');
		quantity.value = '2';
		quantity.dispatchEvent(new Event('input', { bubbles: true }));

		expect(document.querySelector('[data-total-display-text]').textContent).toBe('$8.00');
		expect(document.querySelectorAll('[data-total-field]')).toHaveLength(1);
	});
});
