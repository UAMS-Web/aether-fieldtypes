// @vitest-environment jsdom

import Alpine from '@alpinejs/csp';
import { afterEach, beforeAll, describe, expect, it } from 'vitest';

import { registerReplicatorField, registerReplicatorSet } from './replicator-field.js';

/**
 * A replicator re-rendered with old input, after a failed validation, under the real `@alpinejs/csp`
 * build (UAMS-Web/aether-fieldtypes#387).
 *
 * The markup is the one the `alpine_csp` driver of `aether-alpine-csp-forms` produces: each set's scope
 * is seeded with the row's values keyed by bare handle (`Replicator::setValuesJson()`), and the driver
 * binds a set subfield's `x-model` to that bare handle, with no `.fill`, while its `name` keeps the
 * bracketed shape the server reads. Statamic's own `alpine` driver binds `contacts[0][name]` instead,
 * which reads nothing; the replicator needs the `alpine_csp` driver.
 */

beforeAll(() => {
	window.Alpine = Alpine;
	registerReplicatorSet(Alpine);
	registerReplicatorField(Alpine);
	Alpine.data('contactForm', () => ({ contacts: [] }));
	Alpine.start();
});

afterEach(async () => {
	document.body.innerHTML = '';
	await settle();
});

/** Let Alpine finish what a change started. */
function settle() {
	return new Promise((resolve) => {
		setTimeout(resolve, 20);
	});
}

/**
 * One set as the form tag renders it on a re-render, the server's own `value` included.
 *
 * @param {number} index
 * @param {string} seed The set scope's seed, as `Replicator::setValuesJson()` writes it.
 * @param {string} rendered The `value` the server rendered.
 * @returns {string}
 */
function set(index, seed, rendered) {
	return `
		<div class="replicator-field__set" data-replicator-set data-replicator-set-label="Contact" x-data='replicatorSet(${seed})'>
			<input type="hidden" name="contacts[${index}][type]" value="contact">
			<input type="hidden" name="contacts[${index}][enabled]" value="0">
			<input type="checkbox" name="contacts[${index}][enabled]" value="1" checked>
			<div class="replicator-field__fields">
				<template x-if="true">
					<div class="replicator-field__field">
						<input type="text" name="contacts[${index}][name]" id="form-contacts-${index}-name" value="${rendered}" x-model="name">
					</div>
				</template>
			</div>
		</div>`;
}

/**
 * Put a form holding a replicator with the given sets on the page and start Alpine on it.
 *
 * @param {string} sets
 * @returns {Promise<HTMLFormElement>}
 */
async function mount(sets) {
	document.body.innerHTML = `
		<form x-data="contactForm">
			<div class="replicator-field" x-data="replicatorField()" data-replicator-handle="contacts" data-replicator-min-sets="0" data-replicator-index-token="REPLICATORSETINDEX">
				<div class="replicator-field__sets" data-replicator-sets>${sets}</div>
			</div>
		</form>`;
	const form = document.querySelector('form');
	Alpine.initTree(form);
	await settle();

	return form;
}

/**
 * The value of each set's Name input, in order.
 *
 * @param {HTMLFormElement} form
 * @returns {string[]}
 */
function names(form) {
	return [...form.querySelectorAll('input[type="text"]')].map((input) => input.value);
}

describe('a replicator re-rendered with old input', () => {
	it('shows each set field with its re-rendered value', async () => {
		const form = await mount(set(0, '{"name":"First"}', 'First') + set(1, '{"name":"Second"}', 'Second'));

		expect(names(form)).toEqual(['First', 'Second']);
	});

	it('posts each set field with its re-rendered value', async () => {
		const form = await mount(set(0, '{"name":"First"}', 'First') + set(1, '{"name":"Second"}', 'Second'));

		form.dispatchEvent(new Event('submit', { cancelable: true }));
		const posted = new FormData(form);

		expect(posted.get('contacts[0][name]')).toBe('First');
		expect(posted.get('contacts[1][name]')).toBe('Second');
		expect(posted.getAll('contacts[0][enabled]')).toEqual(['0', '1']);
	});

	it('takes the value from the set scope, not from the rendered markup', async () => {
		// The control: a seed without the value empties the input whatever the server rendered, so the
		// two tests above pass because of the seed.
		const form = await mount(set(0, '{"name":null}', 'First'));

		expect(names(form)).toEqual(['']);
	});
});
