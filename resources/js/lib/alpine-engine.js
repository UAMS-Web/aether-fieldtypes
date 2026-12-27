/**
 * Shared registration helper for per-element Alpine engines.
 *
 * Each public-form "engine" (for example the calculation reactivity or the
 * person name display format reactivity that the fieldtype families add) follows
 * the same lifecycle:
 *
 *   1. Wait for Alpine to finish booting (so the form's `x-data` proxy is
 *      reachable via `Alpine.$data(form)`).
 *   2. Scan the page for elements matching a selector.
 *   3. Skip elements that have already been wired up (idempotent re-runs).
 *   4. Mark each wired element with a flag attribute and hand it to a
 *      per-engine `init(element)` callback.
 *   5. Keep watching the page, so an element a condition shows later is wired too,
 *      and release what the engine added for an element that has left.
 *
 * Centralizing the lifecycle here means a new engine is roughly fifteen
 * lines: an `initElement` function plus one `registerAlpineEngine(...)`
 * call. Bug fixes (e.g., a new Alpine bootstrap event in a future
 * Statamic / Alpine release) land in one place.
 */

/**
 * @typedef {Object} RegisterAlpineEngineOptions
 * @property {string} selector
 *   CSS selector matching elements this engine should bind to.
 * @property {string} boundAttr
 *   Camel-cased `dataset` key used as the idempotency flag. Becomes the
 *   `data-<kebab>` HTML attribute. E.g., `"calculationBound"` →
 *   `data-calculation-bound="1"` once the element is wired.
 * @property {(el: Element) => void} init
 *   Engine-specific binding logic. Called once per matched element after
 *   Alpine has initialized.
 */

/**
 * Whether Alpine has begun initializing the page's tree.
 *
 * `Alpine.version` is set when the module is imported, so it proves nothing about
 * start order. Alpine marks each `x-data` element with `_x_dataStack` while it
 * initializes the tree, so the first such element carrying it is the signal that
 * `Alpine.start()` has run. That is "begun", not "finished": the mark is set
 * before `alpine:initialized` fires. While the page is still parsing the answer is
 * always no, because the document may not hold the `x-data` element yet. A complete
 * page with no `x-data` element has nothing to wait for, so an early bind is
 * harmless there. Only the first `x-data` element is consulted; registering in the
 * gap between a host inserting a new first `x-data` element and Alpine reaching it
 * is not covered.
 *
 * @returns {boolean}
 */
function alpineHasStarted() {
	if (document.readyState === 'loading' || !window.Alpine) return false;

	const root = document.querySelector('[x-data]');

	return root === null || root._x_dataStack !== undefined;
}

/**
 * Register a per-element Alpine engine. Safe to call from a module's top
 * level, while the page parses and before or after `Alpine.start()`; binding
 * waits until Alpine has begun initializing the tree.
 *
 * Once the first scan has run, the page is watched for elements that arrive later,
 * such as a field a condition shows (`<template x-if>` adds it when the condition
 * is met and makes a new element each time it is shown again). Each matching
 * element is bound once, as soon as it is inserted.
 *
 * `init` may return a function. It is called once when the bound element has left
 * the page, so a watcher the element's engine added outside the element (an
 * `Alpine.effect`, a listener on the form) does not outlive it. A removed element
 * that comes back is bound again.
 *
 * One element whose `init` throws does not stop the others: the error is logged
 * with the selector, the element is left unbound so a later `bind()` retries it,
 * and the scan continues. The page watcher does not retry it (a failing element
 * would log on every change to the page); only `bind()` does. Because a retry
 * runs `init` again, `init` should be idempotent or throw before it attaches
 * listeners or watchers.
 *
 * @param {RegisterAlpineEngineOptions} options
 * @returns {() => void}
 *   Scans for unbound matching elements and binds them, retrying any whose
 *   `init` threw. Idempotent. The page watcher makes calling it unnecessary for
 *   an inserted element.
 */
export function registerAlpineEngine({ selector, boundAttr, init }) {
	/** Cleanup functions `init` returned, by the element they belong to. */
	const cleanups = new Map();

	/** Elements whose `init` threw, left for `bind()` to retry. */
	const failed = new WeakSet();

	let observer = null;

	/**
	 * Whether a mutation record inserted an element the engine binds to, or one that holds such an
	 * element. Text nodes are skipped, so an engine writing its own display text never wakes it.
	 *
	 * @param {MutationRecord} record
	 * @returns {boolean}
	 */
	const insertsMatch = (record) =>
		Array.from(record.addedNodes).some(
			(node) => node.nodeType === 1 && (node.matches(selector) || node.querySelector(selector) !== null),
		);

	/** Run the cleanup of every bound element that has left the page, and let it be bound again. */
	const releaseDetached = () => {
		cleanups.forEach((cleanup, el) => {
			if (el.isConnected) return;

			cleanups.delete(el);
			delete el.dataset[boundAttr];
			cleanup();
		});
	};

	/**
	 * Bind every unbound matching element.
	 *
	 * @param {boolean} retryFailed  Whether to try an element whose `init` threw again.
	 */
	const scan = (retryFailed) => {
		document.querySelectorAll(selector).forEach((el) => {
			if (el.dataset[boundAttr] === '1') return;
			if (!retryFailed && failed.has(el)) return;
			el.dataset[boundAttr] = '1';

			try {
				const cleanup = init(el);
				failed.delete(el);
				if (typeof cleanup === 'function') cleanups.set(el, cleanup);
			} catch (error) {
				// Clear the flag so a later bind() retries this element.
				delete el.dataset[boundAttr];
				failed.add(el);
				console.error(`registerAlpineEngine: init failed for selector "${selector}"`, error);
			}
		});

		watch();
	};

	/** Start watching the page for later insertions and removals, once. */
	const watch = () => {
		const root = document.documentElement;
		if (observer !== null || !root || typeof MutationObserver !== 'function') return;

		observer = new MutationObserver((records) => {
			if (records.some((record) => record.removedNodes.length > 0)) releaseDetached();
			if (records.some(insertsMatch)) scan(false);
		});
		observer.observe(root, { childList: true, subtree: true });
	};

	const bind = () => scan(true);
	const bindFirst = () => scan(false);

	// Alpine fires `alpine:initialized` once, after it has initialized the tree.
	// Listen for it whenever Alpine has not provably started, which covers a
	// registration made while the page parses and one made after the module
	// loaded but before a deferred `Alpine.start()`.
	if (alpineHasStarted()) {
		queueMicrotask(bindFirst);
	} else {
		document.addEventListener('alpine:initialized', bindFirst, { once: true });
	}

	return bind;
}
