// cspell:ignore ustar
import { spawnSync } from 'node:child_process'
import { mkdirSync, mkdtempSync, rmSync, writeFileSync } from 'node:fs'
import { tmpdir } from 'node:os'
import { join } from 'node:path'
import { afterEach, describe, expect, it } from 'vitest'
import { tarFilePaths, unexpectedPaths } from './check-download-archive.mjs'

const SCRIPT = join(import.meta.dirname, 'check-download-archive.mjs')

/** One 512-byte tar header, with the checksum field left blank (the parser does not read it). */
function header(name, size, type) {
    const block = Buffer.alloc(512)
    block.write(name, 0, 'utf8')
    block.write(size.toString(8).padStart(11, '0'), 124, 'ascii')
    block.write(type, 156, 'ascii')
    block.write('ustar', 257, 'ascii')

    return block
}

function padded(body) {
    return Buffer.concat([body, Buffer.alloc((512 - (body.length % 512)) % 512)])
}

describe('unexpectedPaths', () => {
    it('accepts the package files and the folders it ships', () => {
        expect(unexpectedPaths([
            'composer.json',
            'LICENSE',
            'README.md',
            'src/ServiceProvider.php',
            'config/maps.php',
            'resources/js/alpine.js',
            'resources/dist/build/manifest.json',
            'resources/views/fieldtypes/text.blade.php',
        ])).toEqual([])
    })

    it('names a test file in a shipped folder', () => {
        expect(unexpectedPaths(['resources/js/alpine.js', 'resources/js/alpine.test.js', 'src/a.spec.ts'])).toEqual([
            'resources/js/alpine.test.js',
            'src/a.spec.ts',
        ])
    })

    it('names a top-level file or folder nobody decided to ship', () => {
        expect(unexpectedPaths(['cspell.json', 'tests/Pest.php', 'resources/other/x.js'])).toEqual([
            'cspell.json',
            'tests/Pest.php',
            'resources/other/x.js',
        ])
    })
})

describe('tarFilePaths', () => {
    it('reads file names, skips directories, and takes a long name from its pax header', () => {
        const longName = `src/${'a'.repeat(120)}.php`
        const pax = Buffer.from(`${longName.length + 7 + String(longName.length + 7).length} path=${longName}\n`)
        const tar = Buffer.concat([
            header('src/', 0, '5'),
            header('src/ServiceProvider.php', 3, '0'),
            padded(Buffer.from('php')),
            header('PaxHeader', pax.length, 'x'),
            padded(pax),
            header(longName.slice(0, 99), 0, '0'),
            Buffer.alloc(1024),
        ])

        expect(tarFilePaths(tar)).toEqual(['src/ServiceProvider.php', longName])
    })
})

// Each case spawns git four times and node once, which takes seconds on a loaded runner.
describe('the command', { timeout: 30000 }, () => {
    let root

    afterEach(() => {
        if (root) rmSync(root, { recursive: true, force: true })
        root = undefined
    })

    function repository(files) {
        root = mkdtempSync(join(tmpdir(), 'download-archive-'))
        for (const [path, content] of Object.entries(files)) {
            mkdirSync(join(root, path, '..'), { recursive: true })
            writeFileSync(join(root, path), content)
        }
        // A fixture commit that failed would leave no HEAD, and the empty-archive case would then
        // pass on git's failure rather than on an empty archive, so each step must succeed.
        const git = (...args) => {
            const result = spawnSync('git', ['-c', 'user.name=t', '-c', 'user.email=t@example.com', '-c', 'commit.gpgsign=false', '-c', 'core.hooksPath=/dev/null', ...args], { cwd: root, encoding: 'utf8' })
            expect(result.status, result.stderr).toBe(0)
        }
        git('init', '-q')
        git('add', '.')
        git('commit', '-q', '-m', 'fixture')
    }

    const run = () => spawnSync(process.execPath, [SCRIPT, '--root', root], { encoding: 'utf8' })

    it('passes a download of expected files and prints the count first', () => {
        repository({ 'composer.json': '{}', 'src/A.php': '<?php', '.gitattributes': '/.gitattributes export-ignore\n/tests/ export-ignore\n', 'tests/ATest.php': '<?php' })
        const result = run()

        expect(result.status).toBe(0)
        expect(result.stdout.split('\n')[0]).toBe('archive: 2 file(s)')
    })

    it('fails naming a test file that export-ignore does not cover', () => {
        repository({ 'composer.json': '{}', 'resources/js/a.js': '', 'resources/js/a.test.js': '' })
        const result = run()

        expect(result.status).toBe(1)
        expect(result.stdout).toContain('unexpected: resources/js/a.test.js')
        expect(result.stdout).not.toContain('unexpected: resources/js/a.js')
    })

    it('cannot tell when the archive is empty', () => {
        repository({ '.gitattributes': '* export-ignore\n' })

        expect(run().status).toBe(2)
    })
})
