// @vitest-environment jsdom

import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { registerSignatureField } from './signature-field.js';

// The drawing library is replaced by a recording fake: the component's contract with
// `signature_pad` is which methods it calls and what it does with their results, not how the
// library draws.
const pads = vi.hoisted(() => []);

vi.mock('signature_pad', () => ({
	default: class FakePad {
		constructor(canvas, options) {
			this.canvas = canvas;
			this.options = options;
			this.empty = true;
			this.strokes = [];
			this.calls = [];
			pads.push(this);
		}

		isEmpty() {
			return this.empty;
		}

		toDataURL(type) {
			this.calls.push(['toDataURL', type]);

			return 'data:image/png;base64,DRAWN';
		}

		fromDataURL(value) {
			this.calls.push(['fromDataURL', value]);
		}

		toData() {
			return this.strokes;
		}

		fromData(data) {
			this.calls.push(['fromData', data]);
			this.empty = false;
		}

		clear() {
			this.calls.push(['clear']);
			this.empty = true;
		}
	},
}));

const STORED_DRAWING = 'data:image/png;base64,STORED';

/**
 * Instantiate the `signatureField` component object (without a real Alpine runtime) by capturing
 * the factory `registerSignatureField` registers, then supplying the `$refs` and `$watch` Alpine
 * would provide.
 *
 * @param {object} [options]
 * @param {string} [options.inputValue]  The hidden input's server-rendered value.
 * @param {string} [options.name]  The hidden input's `name`, which is the field handle.
 * @param {boolean} [options.canvas]  Whether the template carries a canvas.
 * @param {object} [options.scope]  Values the surviving form scope already holds, by handle.
 * @returns {{field: object, watchers: Array<{key: string, callback: Function}>, canvas: object|null}}
 */
function makeField({ inputValue = '', name = 'signature', canvas = true, scope = {} } = {}) {
	let factory;
	registerSignatureField({ data: (_name, f) => { factory = f; } });

	const watchers = [];
	const canvasElement = canvas
		? {
			width: 0,
			height: 0,
			offsetWidth: 300,
			offsetHeight: 100,
			scaled: [],
			focus: vi.fn(),
			getContext() {
				return { scale: (x, y) => canvasElement.scaled.push([x, y]) };
			},
		}
		: null;

	const field = Object.assign(factory(), scope, {
		$refs: { input: { name, value: inputValue }, canvas: canvasElement, typed: { focus: vi.fn() } },
		$nextTick: (callback) => callback(),
		$watch: (key, callback) => watchers.push({ key, callback }),
	});

	return { field, watchers, canvas: canvasElement };
}

beforeEach(() => {
	pads.length = 0;
});

describe('signatureField init', () => {
	it('restores a stored drawing into the pad and keeps it as the value', async () => {
		const { field } = makeField({ inputValue: STORED_DRAWING });

		await field.init();

		expect(pads).toHaveLength(1);
		expect(pads[0].calls).toContainEqual(['fromDataURL', STORED_DRAWING]);
		expect(field.value).toBe(STORED_DRAWING);
		expect(field.mode).toBe('draw');
	});

	it('does not restore anything when there is no stored value', async () => {
		const { field } = makeField();

		await field.init();

		expect(pads[0].calls.filter(([name]) => name === 'fromDataURL')).toEqual([]);
		expect(field.value).toBe('');
	});

	it('opens in type mode, attested, when the stored value is a typed name', async () => {
		const { field } = makeField({ inputValue: 'Ada Lovelace' });

		await field.init();

		expect(field.mode).toBe('type');
		expect(field.typedName).toBe('Ada Lovelace');
		expect(field.attested).toBe(true);
		expect(pads[0].calls.filter(([name]) => name === 'fromDataURL')).toEqual([]);
	});

	it('prefers the value the surviving form scope carries over the rebuilt input', async () => {
		const { field } = makeField({ inputValue: '', scope: { signature: STORED_DRAWING } });

		await field.init();

		expect(field.handle).toBe('signature');
		expect(field.value).toBe(STORED_DRAWING);
		expect(pads[0].calls).toContainEqual(['fromDataURL', STORED_DRAWING]);
	});

	it('mirrors each later value change out to the form scope under its handle', async () => {
		const { field, watchers } = makeField();

		await field.init();
		const watcher = watchers.find(({ key }) => key === 'value');
		watcher.callback('typed');

		expect(field.signature).toBe('typed');
	});

	it('builds no pad and draws nothing when the template has no canvas', async () => {
		const { field } = makeField({ canvas: false });

		await field.init();

		expect(pads).toEqual([]);
		expect(field.pad).toBeNull();
	});

	it('configures a transparent pad with a black pen', async () => {
		const { field } = makeField();

		await field.init();

		expect(pads[0].options).toEqual({
			penColor: '#000000',
			backgroundColor: 'rgba(255, 255, 255, 0)',
		});
	});

	it('persists the drawing to the value each time a stroke ends', async () => {
		const { field } = makeField();
		await field.init();

		pads[0].empty = false;
		pads[0].onEnd();

		expect(field.value).toBe('data:image/png;base64,DRAWN');
		expect(pads[0].calls).toContainEqual(['toDataURL', 'image/png']);
	});
});

describe('signatureField drawing', () => {
	it('emits an empty value for an empty pad, never a blank image', async () => {
		const { field } = makeField();
		await field.init();
		field.value = 'stale';

		field.captureDrawing();

		expect(field.value).toBe('');
		expect(pads[0].calls.filter(([name]) => name === 'toDataURL')).toEqual([]);
	});

	it('emits a PNG data URL once something is drawn', async () => {
		const { field } = makeField();
		await field.init();
		pads[0].empty = false;

		field.captureDrawing();

		expect(field.value).toBe('data:image/png;base64,DRAWN');
	});

	it('clears the pad and the value', async () => {
		const { field } = makeField({ inputValue: STORED_DRAWING });
		await field.init();

		field.clear();

		expect(pads[0].calls).toContainEqual(['clear']);
		expect(field.value).toBe('');
	});

	it('clears the value without a pad when the library never loaded', () => {
		const { field } = makeField({ inputValue: STORED_DRAWING });
		field.value = STORED_DRAWING;

		field.clear();

		expect(field.value).toBe('');
	});

	it('rescales the canvas to the device pixel ratio and keeps the strokes', async () => {
		const { field, canvas } = makeField();
		await field.init();
		const strokes = [{ points: [1, 2] }];
		pads[0].strokes = strokes;
		pads[0].calls.length = 0;
		window.devicePixelRatio = 2;

		field.resizeCanvas();

		expect(canvas.width).toBe(600);
		expect(canvas.height).toBe(200);
		expect(canvas.scaled.at(-1)).toEqual([2, 2]);
		expect(pads[0].calls).toContainEqual(['fromData', strokes]);
		expect(field.value).toBe('data:image/png;base64,DRAWN');
	});

	it('does not restore strokes after a resize when nothing was drawn', async () => {
		const { field } = makeField();
		await field.init();
		pads[0].calls.length = 0;

		field.resizeCanvas();

		expect(pads[0].calls.filter(([name]) => name === 'fromData')).toEqual([]);
	});

	it('removes its resize listener on teardown', async () => {
		const added = vi.spyOn(window, 'addEventListener');
		const removed = vi.spyOn(window, 'removeEventListener');
		const { field } = makeField();
		await field.init();

		field.destroy();

		const handler = added.mock.calls.find(([type]) => type === 'resize')[1];
		expect(removed).toHaveBeenCalledWith('resize', handler);
		added.mockRestore();
		removed.mockRestore();
	});
});

describe('signatureField typed fallback', () => {
	it('submits nothing for a typed name until it is attested', () => {
		const { field } = makeField();
		field.typedName = '  Ada Lovelace  ';

		field.syncTyped();
		expect(field.value).toBe('');

		field.attested = true;
		field.syncTyped();
		expect(field.value).toBe('Ada Lovelace');
	});

	it('submits nothing for an attested blank name', () => {
		const { field } = makeField();
		field.typedName = '   ';
		field.attested = true;

		field.syncTyped();

		expect(field.value).toBe('');
	});

	it('switches to type mode with the typed value and back to the drawing', async () => {
		const { field } = makeField();
		await field.init();
		pads[0].empty = false;
		field.typedName = 'Ada';
		field.attested = true;

		field.useTypeMode();
		expect(field.mode).toBe('type');
		expect(field.value).toBe('Ada');

		field.useDrawMode();
		expect(field.mode).toBe('draw');
		expect(field.value).toBe('data:image/png;base64,DRAWN');
	});
});

describe('signatureField focus after a mode switch', () => {
	beforeEach(() => {
		vi.stubGlobal('requestAnimationFrame', (callback) => callback());
	});

	afterEach(() => {
		vi.unstubAllGlobals();
	});

	it('moves to the typed name in type mode', () => {
		const { field, canvas } = makeField();
		field.useTypeMode();

		expect(field.$refs.typed.focus).toHaveBeenCalledOnce();
		expect(canvas.focus).not.toHaveBeenCalled();
	});

	it('moves to the drawing area in draw mode', () => {
		const { field, canvas } = makeField();
		field.useDrawMode();

		expect(canvas.focus).toHaveBeenCalledOnce();
		expect(field.$refs.typed.focus).not.toHaveBeenCalled();
	});

	it('waits for the frame in which Alpine shows the control', () => {
		const frames = [];
		vi.stubGlobal('requestAnimationFrame', (callback) => frames.push(callback));

		const { field } = makeField();
		field.useTypeMode();
		expect(field.$refs.typed.focus).not.toHaveBeenCalled();

		frames.forEach((callback) => callback());
		expect(field.$refs.typed.focus).toHaveBeenCalledOnce();
	});
});
