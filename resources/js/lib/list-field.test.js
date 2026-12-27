// @vitest-environment jsdom

import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { registerListField } from './list-field.js';

/**
 * Instantiate the `listField` component object (without a real Alpine runtime) by capturing
 * the factory `registerListField` registers, then invoking it with the same arguments the
 * partial passes.
 *
 * @param {Array<string>|undefined} items  Initial rows.
 * @param {number|undefined} max  The `max_items` ceiling.
 * @param {number|undefined} min  The `min_items` floor.
 * @returns {object} A fresh component state object.
 */
function makeList(items, max, min) {
	let factory;
	registerListField({ data: (_name, f) => { factory = f; } });

	return Object.assign(factory(...[items, max, min].filter((a) => a !== undefined)), {
		$root: document.createElement('div'),
		$nextTick: (callback) => callback(),
	});
}

/**
 * Mount a list on a root that holds one input per row and an Add button, as the partial renders
 * it. `$nextTick` redraws the rows first, the way Alpine's `x-for` has by the time it calls back.
 *
 * @param {Array<string>} items  Initial rows.
 * @param {number} [min]  The `min_items` floor.
 * @returns {{list: object, root: HTMLElement}}
 */
function mountList(items, min = 0) {
	document.body.innerHTML = '<div data-list-id="form-pills" data-list-label="Mom\'s medicines"><p></p><button data-list-add>Add</button></div>';
	const root = document.body.firstElementChild;
	const list = makeList(items, 9, min);

	const draw = () => {
		root.querySelector('p').innerHTML = list.items.map(() => '<input data-list-input>').join('');
	};
	draw();

	list.$root = root;
	list.$nextTick = (callback) => { draw(); callback(); };

	return { list, root };
}

describe('listField', () => {
	it('declares items so each field instance owns its own array', () => {
		// Alpine resolves an x-model identifier up the scope stack, so an undeclared `items`
		// would be found on an ancestor and two list fields on one form would share rows.
		const a = makeList(['x']);
		const b = makeList(['y']);
		a.items.push('z');

		expect(a.items).toEqual(['x', 'z']);
		expect(b.items).toEqual(['y']);
	});

	it('defaults to a single empty row when given nothing usable', () => {
		expect(makeList().items).toEqual(['']);
		expect(makeList([]).items).toEqual(['']);
	});

	it('seeds from a prior submission', () => {
		expect(makeList(['first', 'second']).items).toEqual(['first', 'second']);
	});

	it('adds rows up to max_items and no further', () => {
		const list = makeList([''], 3, 1);
		list.add();
		list.add();
		expect(list.items).toHaveLength(3);

		list.add();
		expect(list.items).toHaveLength(3);
		expect(list.canAdd()).toBe(false);
	});

	it('removes the addressed row, never dropping below min_items', () => {
		const list = makeList(['a', 'b', 'c'], 9, 2);
		list.remove(1);
		expect(list.items).toEqual(['a', 'c']);

		// At the floor, removal is refused rather than silently shrinking the field.
		list.remove(0);
		expect(list.items).toEqual(['a', 'c']);
		expect(list.canRemove()).toBe(false);
	});

	it('gates add and remove independently of each other', () => {
		const list = makeList(['a', 'b'], 2, 2);
		expect(list.canAdd()).toBe(false);
		expect(list.canRemove()).toBe(false);
	});
});

describe('listField names', () => {
	it('names each row with the field label and its row number', () => {
		const { list } = mountList(['a', 'b']);

		expect(list.rowName(0)).toBe("Mom's medicines 1");
		expect(list.rowName(1)).toBe("Mom's medicines 2");
	});

	it('numbers the rows alone when the field has no label', () => {
		expect(makeList(['a']).rowName(0)).toBe('1');
	});

	it('gives the first row alone the field id', () => {
		const { list } = mountList(['a', 'b']);

		expect(list.rowId(0)).toBe('form-pills');
		expect(list.rowId(1)).toBeNull();
	});
});

describe('listField focus after a removal', () => {
	beforeEach(() => {
		vi.stubGlobal('requestAnimationFrame', (callback) => callback());
	});

	afterEach(() => {
		vi.unstubAllGlobals();
	});

	it('moves to the row that took the place of the removed one', () => {
		const { list, root } = mountList(['a', 'b', 'c']);
		list.remove(1);

		expect(document.activeElement).toBe(root.querySelectorAll('[data-list-input]')[1]);
	});

	it('moves to the new last row when the last one is removed', () => {
		const { list, root } = mountList(['a', 'b', 'c']);
		list.remove(2);

		expect(document.activeElement).toBe(root.querySelectorAll('[data-list-input]')[1]);
	});

	it('moves to the Add button when no row is left', () => {
		const { list, root } = mountList(['a']);
		list.remove(0);

		expect(document.activeElement).toBe(root.querySelector('[data-list-add]'));
	});

	it('leaves the focus alone when the floor refuses the removal', () => {
		const { list } = mountList(['a'], 1);
		list.remove(0);

		expect(document.activeElement).toBe(document.body);
	});

	it('finds the rows although the clicked button left the page with its own', () => {
		// Alpine resolves `$root` from the clicked element, which a removal can detach
		const { list, root } = mountList(['a', 'b']);
		const draw = list.$nextTick;
		list.$nextTick = (callback) => { list.$root = undefined; draw(callback); };
		list.remove(1);

		expect(document.activeElement).toBe(root.querySelector('[data-list-input]'));
	});
});
