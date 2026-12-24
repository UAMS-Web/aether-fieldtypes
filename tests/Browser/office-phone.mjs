// cspell:ignore networkidle
import assert from 'node:assert/strict'

// Only call this with an authenticated Playwright page on a disposable Statamic site.
export async function checkOfficePhone(page, entryUrl) {
    const url = new URL(entryUrl)
    assert.equal(url.hostname, '127.0.0.1')
    assert.equal(url.protocol, 'http:')
    assert.match(url.pathname, /^\/cp\/collections\/pages\/entries\/[a-f0-9-]+$/)

    await page.goto(url.href)
    const phone = page.getByRole('textbox', { name: 'Office phone', exact: true })
    await phone.waitFor()
    assert.equal(await phone.inputValue(), '', 'Start with the empty fixture')
    const title = page.getByRole('textbox', { name: /^Title/ })
    // Let the editor finish moving focus on initial load before sending keys.
    await page.waitForLoadState('networkidle')
    assert.equal(await title.inputValue(), 'Keyboard pilot fixture')
    assert.ok(await title.evaluate(input => input === document.activeElement), 'Title has initial focus')
    await page.keyboard.press('Tab')
    assert.ok(await phone.evaluate(input => input === document.activeElement), 'Tab reaches Office phone')
    await page.keyboard.type('2025550146')
    await page.keyboard.press('Tab')
    assert.ok(await phone.evaluate(input => input !== document.activeElement), 'Tab leaves Office phone')
    await page.keyboard.press('Shift+Tab')
    assert.ok(await phone.evaluate(input => input === document.activeElement), 'Shift+Tab returns to Office phone')
    const save = page.getByRole('button', { name: 'Save & Publish', exact: true })
    for (let n = 0; n < 20 && !await save.evaluate(button => button === document.activeElement); n++) {
        await page.keyboard.press('Shift+Tab')
    }
    assert.ok(await save.evaluate(button => button === document.activeElement), 'Keyboard reaches Save & Publish')
    const saved = page.waitForResponse(response =>
        response.url().split('?')[0] === url.href && response.request().method() === 'PATCH')
    const [response] = await Promise.all([saved, page.keyboard.press('Enter')])
    assert.ok(response.ok(), 'The editor saved the entry')
    const fresh = await page.context().newPage()
    try {
        await fresh.goto(url.href)
        const reopened = fresh.getByRole('textbox', { name: 'Office phone', exact: true })
        assert.equal(await reopened.inputValue(), '(202) 555-0146')
    } finally {
        await fresh.close()
    }
}
