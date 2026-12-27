import { copyFileSync } from 'node:fs';
import { build } from 'vite';

const dir = 'tests/Browser/late-fields';

await build({
	configFile: false,
	logLevel: 'warn',
	build: {
		outDir: `${dir}/dist`,
		emptyOutDir: true,
		lib: { entry: `${dir}/entry.js`, formats: ['iife'], name: 'LateFields', fileName: () => 'late.js' },
	},
});

copyFileSync(`${dir}/index.html`, `${dir}/dist/index.html`);
