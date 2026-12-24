# Office phone keyboard pilot

Run this opt-in check only on a disposable Statamic starter site. It publishes the local sample page. Do not use a real site, account or record. The browser accepts only requests to the local test server. No browser package is added to the add-on.

## Prepare the fixture

1. Create an empty Statamic 6 starter with the add-on installed from the checkout as a Composer path repository. Run the site's normal asset publishing steps. The pilot used Statamic 6.45.0, PHP 8.4 and Playwright 1.60.0.
2. In the starter site install Playwright with `npm install --no-save --package-lock=false playwright@1.60.0` and run `npx playwright install chromium`.
3. Copy `pages.yaml` from this directory to the site's `resources/blueprints/collections/pages/pages.yaml`. Set the published sample page in `content/collections/pages/home.md` to title `Keyboard pilot fixture` and blueprint `pages`. Keep its original ID. Leave `office_phone` absent. Keep a clean copy for repeat runs.
4. Create a disposable editor with `php please make:user` using `editor@example.test` and permission to edit and publish that page. Use a temporary password. Do not store it in this repository.
5. Serve the site on loopback only. Use the same origin for the site and browser, for example `http://127.0.0.1:18430`.

## Run

From the test site root set the environment variables `PILOT_PORT` to the local port, `PILOT_ENTRY` to the sample page ID and `PILOT_PASSWORD` to the temporary password. Run `node <add-on>/tests/Browser/run-office-phone.mjs` with the path to the add-on checkout. The test expects the English Control Panel with the title field focused on entry.

The test tabs to Office phone, types a fictional number, leaves and returns, then uses Shift+Tab to reach Save & Publish and Enter to save. It checks the saved file and opens a new page to verify the displayed value.

Restore the empty sample before each run. For a negative check, change the field display name to Wrong label. The test must fail to find Office phone. Restore the label and confirm the test passes again. Stop the test site and discard the temporary credentials after use.
