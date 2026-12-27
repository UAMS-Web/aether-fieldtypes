import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { registerAlpineEngine } from './alpine-engine.js';

/**
 * A minimal DOM: elements matching the selector, each with a dataset the helper flags, and an
 * optional `x-data` root. `started` mirrors what Alpine does while it initializes the tree:
 * it sets `_x_dataStack` on every `x-data` element.
 *
 * @param {string} readyState
 * @param {{ ids?: string[], root?: 'none' | 'unstarted' | 'started' }} [options]
 */
function fakeDocument(readyState, { ids = ['a'], root = 'none' } = {}) {
	const elements = ids.map((id) => ({ id, dataset: {} }));
	const listeners = {};
	const rootElement = root === 'none' ? null : root === 'started' ? { _x_dataStack: [] } : {};

	return {
		el: elements[0],
		elements,
		listeners,
		document: {
			readyState,
			querySelector: (selector) => (selector === '[x-data]' ? rootElement : null),
			querySelectorAll: () => elements,
			addEventListener: (name, handler) => {
				listeners[name] = handler;
			},
			documentElement: {},
		},
	};
}

/**
 * Stand in for the browser's `MutationObserver`: it records what the engine observes and lets a test
 * deliver mutation records, as the browser does after a change to the page.
 *
 * @returns {{ observed: Array<{ target: object, options: object }>, deliver: (records: object[]) => void }}
 */
function fakeMutationObserver() {
	const observed = [];
	let callback = null;

	vi.stubGlobal(
		'MutationObserver',
		class {
			constructor(handler) {
				callback = handler;
			}

			observe(target, options) {
				observed.push({ target, options });
			}
		},
	);

	return { observed, deliver: (records) => callback(records) };
}

/** A mutation record that inserted the given nodes. */
const inserted = (...nodes) => ({ addedNodes: nodes, removedNodes: [] });

/** A mutation record that removed the given nodes. */
const removed = (...nodes) => ({ addedNodes: [], removedNodes: nodes });

/** An inserted element that matches the engine's selector. */
const matchingNode = () => ({ nodeType: 1, matches: () => true, querySelector: () => null });

describe('registerAlpineEngine', () => {
	beforeEach(() => {
		vi.stubGlobal('queueMicrotask', (callback) => callback());
	});

	afterEach(() => {
		vi.unstubAllGlobals();
		vi.restoreAllMocks();
	});

	describe('start order', () => {
		it('waits for alpine:initialized while the page is still parsing', () => {
			const { el, listeners, document } = fakeDocument('loading');
			vi.stubGlobal('document', document);
			vi.stubGlobal('window', {});
			const init = vi.fn();

			registerAlpineEngine({ selector: '[data-x]', boundAttr: 'xBound', init });

			// Nothing is bound until Alpine signals it is ready
			expect(init).not.toHaveBeenCalled();
			listeners['alpine:initialized']();
			expect(init).toHaveBeenCalledWith(el);
			expect(el.dataset.xBound).toBe('1');
		});

		it('binds at once when registered after Alpine started', () => {
			const { el, document } = fakeDocument('complete', { root: 'started' });
			vi.stubGlobal('document', document);
			vi.stubGlobal('window', { Alpine: { version: '3.0.0' } });
			const init = vi.fn();

			registerAlpineEngine({ selector: '[data-x]', boundAttr: 'xBound', init });

			expect(init).toHaveBeenCalledWith(el);
		});

		it('waits for alpine:initialized while the page parses even when Alpine is imported', () => {
			// A classic script can run mid-parse with `window.Alpine` set and no `x-data` element parsed yet
			const { listeners, document } = fakeDocument('loading');
			vi.stubGlobal('document', document);
			vi.stubGlobal('window', { Alpine: { version: '3.0.0' } });
			const init = vi.fn();

			registerAlpineEngine({ selector: '[data-x]', boundAttr: 'xBound', init });

			expect(init).not.toHaveBeenCalled();
			expect(typeof listeners['alpine:initialized']).toBe('function');
		});

		it('waits for alpine:initialized when Alpine is imported but start() has not run', () => {
			// `Alpine.version` is set at import, so a host that registers an engine and calls
			// `Alpine.start()` in a later module sees it set while the tree is still uninitialized.
			const { el, listeners, document } = fakeDocument('interactive', { root: 'unstarted' });
			vi.stubGlobal('document', document);
			vi.stubGlobal('window', { Alpine: { version: '3.0.0' } });
			const init = vi.fn();

			registerAlpineEngine({ selector: '[data-x]', boundAttr: 'xBound', init });

			expect(init).not.toHaveBeenCalled();
			listeners['alpine:initialized']();
			expect(init).toHaveBeenCalledWith(el);
		});

		it('waits for alpine:initialized when the page is ready but Alpine is absent', () => {
			const { listeners, document } = fakeDocument('complete');
			vi.stubGlobal('document', document);
			vi.stubGlobal('window', {});
			const init = vi.fn();

			registerAlpineEngine({ selector: '[data-x]', boundAttr: 'xBound', init });

			expect(init).not.toHaveBeenCalled();
			expect(typeof listeners['alpine:initialized']).toBe('function');
		});

		it('binds at once on a page with no x-data element once Alpine is present', () => {
			const { el, document } = fakeDocument('complete');
			vi.stubGlobal('document', document);
			vi.stubGlobal('window', { Alpine: { version: '3.0.0' } });
			const init = vi.fn();

			registerAlpineEngine({ selector: '[data-x]', boundAttr: 'xBound', init });

			expect(init).toHaveBeenCalledWith(el);
		});
	});

	it('skips an element that is already bound', () => {
		const { el, document } = fakeDocument('complete', { root: 'started' });
		el.dataset.xBound = '1';
		vi.stubGlobal('document', document);
		vi.stubGlobal('window', { Alpine: { version: '3.0.0' } });
		const init = vi.fn();

		registerAlpineEngine({ selector: '[data-x]', boundAttr: 'xBound', init });

		expect(init).not.toHaveBeenCalled();
	});

	describe('a throwing init', () => {
		it('leaves the other elements bound and logs the selector', () => {
			const { elements, document } = fakeDocument('complete', { ids: ['a', 'b', 'c'], root: 'started' });
			vi.stubGlobal('document', document);
			vi.stubGlobal('window', { Alpine: { version: '3.0.0' } });
			const error = vi.spyOn(console, 'error').mockImplementation(() => {});
			const boom = new Error('boom');
			const init = vi.fn((el) => {
				if (el.id === 'a') throw boom;
			});

			registerAlpineEngine({ selector: '[data-x]', boundAttr: 'xBound', init });

			expect(init).toHaveBeenCalledTimes(3);
			expect(elements.map((el) => el.dataset.xBound)).toEqual([undefined, '1', '1']);
			expect(error).toHaveBeenCalledTimes(1);
			expect(error.mock.calls[0][0]).toContain('"[data-x]"');
			expect(error.mock.calls[0][1]).toBe(boom);
		});

		it('is retried by a later bind()', () => {
			const { elements, document } = fakeDocument('complete', { ids: ['a', 'b'], root: 'started' });
			vi.stubGlobal('document', document);
			vi.stubGlobal('window', { Alpine: { version: '3.0.0' } });
			vi.spyOn(console, 'error').mockImplementation(() => {});
			let failing = true;
			const init = vi.fn((el) => {
				if (el.id === 'a' && failing) throw new Error('boom');
			});

			const bind = registerAlpineEngine({ selector: '[data-x]', boundAttr: 'xBound', init });
			failing = false;
			bind();

			expect(elements.map((el) => el.dataset.xBound)).toEqual(['1', '1']);
			// b was bound on the first pass and is not initialized twice
			expect(init.mock.calls.filter(([el]) => el.id === 'b')).toHaveLength(1);
		});
	});

	describe('elements inserted after Alpine started', () => {
		/**
		 * Register an engine on a page where Alpine has started and the watcher is a fake.
		 *
		 * @param {object} [options]
		 * @param {Function} [init]
		 */
		function register(options = {}, init = vi.fn()) {
			const observer = fakeMutationObserver();
			const fake = fakeDocument('complete', { ids: ['a'], root: 'started', ...options });
			vi.stubGlobal('document', fake.document);
			vi.stubGlobal('window', { Alpine: { version: '3.0.0' } });
			const bind = registerAlpineEngine({ selector: '[data-x]', boundAttr: 'xBound', init });

			return { ...fake, init, bind, observer };
		}

		it('are bound as soon as they are inserted', () => {
			const { elements, init, observer } = register();
			expect(init).toHaveBeenCalledTimes(1);

			elements.push({ id: 'late', dataset: {} });
			observer.deliver([inserted(matchingNode())]);

			expect(init).toHaveBeenCalledTimes(2);
			expect(init.mock.calls[1][0].id).toBe('late');
		});

		it('are bound by bind() as well, once', () => {
			const { elements, init, bind } = register();

			elements.push({ id: 'late', dataset: {} });
			bind();
			bind();

			expect(init).toHaveBeenCalledTimes(2);
		});

		it('watch the whole page, for insertions and removals only', () => {
			const { document, observer } = register();

			expect(observer.observed).toEqual([
				{ target: document.documentElement, options: { childList: true, subtree: true } },
			]);
		});

		it('are not watched for before Alpine has started', () => {
			const observer = fakeMutationObserver();
			const { listeners, document } = fakeDocument('loading');
			vi.stubGlobal('document', document);
			vi.stubGlobal('window', {});

			registerAlpineEngine({ selector: '[data-x]', boundAttr: 'xBound', init: vi.fn() });
			expect(observer.observed).toEqual([]);

			listeners['alpine:initialized']();
			expect(observer.observed).toHaveLength(1);
		});

		it('are left alone when the insertion holds nothing the engine binds', () => {
			const { elements, init, observer } = register();
			elements.push({ id: 'late', dataset: {} });

			// Text, and an element that neither matches nor holds a match, such as an engine's own display text
			observer.deliver([
				inserted({ nodeType: 3 }),
				inserted({ nodeType: 1, matches: () => false, querySelector: () => null }),
				removed(matchingNode()),
			]);

			expect(init).toHaveBeenCalledTimes(1);
		});

		it('are bound when the inserted node holds a matching element', () => {
			const { elements, init, observer } = register();
			elements.push({ id: 'late', dataset: {} });

			observer.deliver([inserted({ nodeType: 1, matches: () => false, querySelector: () => ({}) })]);

			expect(init).toHaveBeenCalledTimes(2);
		});

		it('are not retried by the watcher when init threw, only by bind()', () => {
			vi.spyOn(console, 'error').mockImplementation(() => {});
			let failing = true;
			const init = vi.fn(() => {
				if (failing) throw new Error('boom');
			});
			const { init: bound, bind, observer } = register({}, init);
			expect(bound).toHaveBeenCalledTimes(1);

			observer.deliver([inserted(matchingNode())]);
			expect(bound).toHaveBeenCalledTimes(1);

			failing = false;
			bind();
			expect(bound).toHaveBeenCalledTimes(2);
		});
	});

	describe('an element that has left the page', () => {
		it('has its cleanup run once, and is bound again when it returns', () => {
			const cleanup = vi.fn();
			const init = vi.fn(() => cleanup);
			const observer = fakeMutationObserver();
			const { el, document } = fakeDocument('complete', { root: 'started' });
			el.isConnected = true;
			vi.stubGlobal('document', document);
			vi.stubGlobal('window', { Alpine: { version: '3.0.0' } });
			registerAlpineEngine({ selector: '[data-x]', boundAttr: 'xBound', init });
			expect(init).toHaveBeenCalledTimes(1);

			// Still on the page: a move inside the document removes and inserts it, and it stays bound
			observer.deliver([removed(el), inserted(matchingNode())]);
			expect(cleanup).not.toHaveBeenCalled();

			el.isConnected = false;
			observer.deliver([removed(el)]);
			observer.deliver([removed(el)]);
			expect(cleanup).toHaveBeenCalledTimes(1);
			expect(el.dataset.xBound).toBeUndefined();

			el.isConnected = true;
			observer.deliver([inserted(matchingNode())]);
			expect(init).toHaveBeenCalledTimes(2);
		});

		it('needs no cleanup from an init that returns nothing', () => {
			const observer = fakeMutationObserver();
			const { el, document } = fakeDocument('complete', { root: 'started' });
			el.isConnected = false;
			vi.stubGlobal('document', document);
			vi.stubGlobal('window', { Alpine: { version: '3.0.0' } });
			registerAlpineEngine({ selector: '[data-x]', boundAttr: 'xBound', init: vi.fn() });

			observer.deliver([removed(el)]);

			expect(el.dataset.xBound).toBe('1');
		});
	});
});
