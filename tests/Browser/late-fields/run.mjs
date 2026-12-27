import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { createServer } from 'node:http';
import { chromium } from 'playwright';

const dist = 'tests/Browser/late-fields/dist';
const files = { '/': ['index.html', 'text/html'], '/late.js': ['late.js', 'text/javascript'] };

const server = createServer((request, response) => {
	const entry = files[request.url ?? '/'];
	if (!entry) {
		response.writeHead(404).end();
		return;
	}
	response.writeHead(200, { 'content-type': entry[1] }).end(readFileSync(`${dist}/${entry[0]}`));
});
await new Promise((resolve) => server.listen(18431, '127.0.0.1', resolve));

const browser = await chromium.launch();
const page = await browser.newPage();
const errors = [];
page.on('pageerror', (error) => errors.push(String(error)));
page.on('console', (message) => message.type() === 'error' && errors.push(message.text()));
// Only the local test server may be reached.
await page.route('**/*', (route) =>
	route.request().url().startsWith('http://127.0.0.1:18431/') ? route.continue() : route.abort(),
);

const settle = () => page.waitForTimeout(150);
const steps = [];
const check = async (name, fn) => {
	try {
		await fn();
		steps.push(`ok   ${name}`);
	} catch (error) {
		steps.push(`FAIL ${name}: ${error.message.split('\n')[0]}`);
		process.exitCode = 1;
	}
};
const writesFor = (handle) => page.evaluate((h) => window.writes.filter(([k]) => k === h).map(([, v]) => v), handle);
const clearWrites = () => page.evaluate(() => { window.writes = []; });
const fill = async (selector, value) => { await page.fill(selector, value); await settle(); };

await page.goto('http://127.0.0.1:18431/');
await settle();

await check('a field on the page from the start computes, and the late field is absent', async () => {
	assert.equal(await page.inputValue('#fixed'), 'Fixed 3');
	assert.equal(await page.locator('#out').count(), 0);
	assert.equal(await page.textContent('#total'), '$0.00');
});

await check('a calculated field a condition shows later computes at once', async () => {
	await page.click('#toggle');
	await settle();
	assert.equal(await page.inputValue('#out'), 'Qty 3');
});

await check('a price field shown later is counted in the total', async () => {
	assert.equal(await page.textContent('#total'), '$10.00');
});

await check('both recompute when a value they depend on changes', async () => {
	await fill('#qty', '4');
	assert.equal(await page.inputValue('#out'), 'Qty 4');
	assert.equal(await page.inputValue('#fixed'), 'Fixed 4');
});

await check('hiding the field removes it and stops counting its price', async () => {
	await page.click('#toggle');
	await settle();
	assert.equal(await page.locator('#out').count(), 0);
	assert.equal(await page.textContent('#total'), '$0.00');
});

await check('showing it again computes, and counts the price again', async () => {
	await page.click('#toggle');
	await settle();
	assert.equal(await page.inputValue('#out'), 'Qty 4');
	assert.equal(await page.textContent('#total'), '$10.00');
});

await check('after hide and show, one change runs each formula once', async () => {
	await clearWrites();
	await fill('#qty', '5');
	assert.deepEqual(await writesFor('out'), ['Qty 5']);
	assert.deepEqual(await writesFor('fixed'), ['Fixed 5']);
});

await check('the shown-again price field follows its quantity', async () => {
	await fill('#units', '3');
	assert.equal(await page.textContent('#total'), '$15.00');
});

await check('no error reached the console', async () => {
	assert.deepEqual(errors, []);
});

console.log(steps.join('\n'));
await browser.close();
server.close();
