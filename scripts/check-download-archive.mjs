#!/usr/bin/env node
// cspell:ignore ustar
/**
 * Fail when the Composer download of this package holds a file it is not expected to hold.
 *
 * Composer installs a tagged release from GitHub's download, which is `git archive` of the tag;
 * `.gitattributes` `export-ignore` lines decide what it leaves out. This script runs the same
 * `git archive` on `HEAD` (with `--worktree-attributes`, so the `.gitattributes` being changed is
 * the one read), lists the archive and compares every file with the list below. The list says
 * what the package is: an unexpected file is a test, a tool configuration or a new folder that
 * nobody decided to ship (UAMS-Web/aether-fieldtypes#300).
 *
 * The shared chain's `download-archive` job runs it under its default command.
 *
 * Usage:  node scripts/check-download-archive.mjs [--root <dir>]
 * Output: `archive: N file(s)` first, then each unexpected path, then a verdict line.
 * Exit:   0 = every file is expected.
 *         1 = at least one file is not.
 *         2 = the check could not tell (`git archive` failed, or the archive holds no file).
 */
import { spawnSync } from 'node:child_process'
import { realpathSync } from 'node:fs'
import { resolve } from 'node:path'
import { fileURLToPath } from 'node:url'

/** Files the download holds at its top level. */
export const EXPECTED_FILES = ['composer.json', 'LICENSE', 'README.md', 'CONTRIBUTING.md']

/** Folders the download holds, with everything inside them except a test file. */
export const EXPECTED_DIRECTORIES = ['config/', 'src/', 'resources/css/', 'resources/dist/', 'resources/js/', 'resources/lang/', 'resources/views/']

/** A test file is never expected, whichever folder it sits in. */
export const TEST_FILE = /\.(test|spec)\.[cm]?[jt]s$/

/**
 * The paths among `paths` that the download is not expected to hold.
 *
 * @param {string[]} paths file paths, relative to the archive root
 * @returns {string[]}
 */
export function unexpectedPaths(paths) {
    return paths.filter((path) => {
        if (TEST_FILE.test(path)) return true
        if (EXPECTED_FILES.includes(path)) return false

        return !EXPECTED_DIRECTORIES.some((directory) => path.startsWith(directory))
    })
}

/**
 * The file paths of a tar stream, read from its headers: ustar, with the pax extended headers
 * `git archive` writes for a long name. Directories and the global pax header are skipped.
 *
 * @param {Buffer} tar
 * @returns {string[]}
 */
export function tarFilePaths(tar) {
    const paths = []
    let pendingPath = null
    let offset = 0

    while (offset + 512 <= tar.length) {
        const header = tar.subarray(offset, offset + 512)
        if (header.every((byte) => byte === 0)) break

        const text = (start, length) => header.subarray(start, start + length).toString('utf8').replace(/\0.*$/s, '')
        const size = parseInt(text(124, 12).trim() || '0', 8)
        const type = text(156, 1) || '0'
        const prefix = text(345, 155)
        const name = prefix ? `${prefix}/${text(0, 100)}` : text(0, 100)
        const body = tar.subarray(offset + 512, offset + 512 + size)

        if (type === 'x') {
            // `<length> path=<value>\n` records; only the path matters here.
            const match = body.toString('utf8').match(/\d+ path=([^\n]*)\n/)
            pendingPath = match ? match[1] : null
        } else if (type === '0' || type === '7') {
            paths.push(pendingPath ?? name)
            pendingPath = null
        } else {
            pendingPath = null
        }

        offset += 512 + Math.ceil(size / 512) * 512
    }

    return paths
}

function main(argv) {
    const rootIndex = argv.indexOf('--root')
    const root = rootIndex === -1 ? process.cwd() : resolve(argv[rootIndex + 1] ?? '')

    const archive = spawnSync('git', ['archive', '--worktree-attributes', '--format=tar', 'HEAD'], {
        cwd: root,
        maxBuffer: 512 * 1024 * 1024,
    })
    if (archive.status !== 0) {
        console.error(`check-download-archive: git archive failed in ${root}: ${archive.stderr?.toString().trim() || archive.error?.message}`)
        return 2
    }

    const paths = tarFilePaths(archive.stdout)
    console.log(`archive: ${paths.length} file(s)`)
    if (paths.length === 0) {
        console.error('check-download-archive: the archive holds no file, so nothing was checked')
        return 2
    }

    const unexpected = unexpectedPaths(paths)
    for (const path of unexpected) console.log(`unexpected: ${path}`)

    if (unexpected.length > 0) {
        console.log(`check-download-archive: ${unexpected.length} file(s) the download should not hold. Add an export-ignore line to .gitattributes, or add the path to the expected list in this script if it ships on purpose.`)
        return 1
    }

    console.log('check-download-archive: every file is expected')
    return 0
}

if (process.argv[1] && realpathSync(process.argv[1]) === realpathSync(fileURLToPath(import.meta.url))) {
    process.exit(main(process.argv.slice(2)))
}
