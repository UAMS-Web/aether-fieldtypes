// cspell:ignore networkidle
import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { createRequire } from 'node:module'
import { resolve } from 'node:path'
import { checkOfficePhone } from './office-phone.mjs'

// Resolve Playwright from the disposable test site, outside the add-on's dependencies.
const { chromium } = createRequire(resolve('package.json'))('playwright')
const password = process.env.PILOT_PASSWORD
assert.ok(password, 'Set PILOT_PASSWORD for the disposable editor')
const port = Number(process.env.PILOT_PORT)
assert.ok(Number.isInteger(port) && port > 1023 && port <= 65535)
const origin = 'http://127.0.0.1:' + port
const entry = process.env.PILOT_ENTRY
assert.match(entry, /^[a-f0-9-]{36}$/)

const readHome = () => readFileSync('content/collections/pages/home.md', 'utf8')
assert.ok(readHome().split(/\r?\n/).includes('id: ' + entry), 'Use the disposable starter home page')
assert.doesNotMatch(readHome(), /^office_phone:/m, 'Reset the sample page before running')

const browser = await chromium.launch()
try {
    const context = await browser.newContext({ serviceWorkers: 'block' })
    context.setDefaultTimeout(12000)
    await context.route('**/*', route => new URL(route.request().url()).origin === origin
        ? route.continue()
        : route.abort())
    const page = await context.newPage()
    const entryUrl = origin + '/cp/collections/pages/entries/' + entry
    await page.goto(entryUrl, { waitUntil: 'networkidle' })
    await page.getByRole('textbox', { name: 'Email', exact: true }).fill('editor@example.test')
    await page.locator('input[type=password]').fill(password)
    await page.keyboard.press('Enter')
    await page.waitForURL(url => url.pathname.startsWith('/cp') && !url.pathname.includes('/auth'))
    await checkOfficePhone(page, entryUrl)
    assert.match(readHome(), /^office_phone: ['"]?\+12025550146['"]?\r?$/m)
    console.log('Office phone passed keyboard navigation, save and reopen.')
} finally {
    await browser.close()
}
