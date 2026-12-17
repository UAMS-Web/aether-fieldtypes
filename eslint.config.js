import vue from 'eslint-plugin-vue';
import globals from 'globals';

// Two rules, reporting only: each is set to `warn`, so a finding prints in the job log and the job still
// passes (UAMS-Web/aether-fieldtypes#316). Making either one an `error` is a separate decision, recorded on
// that issue once the findings on the current tree are classified.
export default [
    {
        // Built output, vendored code and the host-app caches are not source.
        ignores: ['node_modules/', 'vendor/', 'storage/', 'resources/dist/'],
    },
    ...vue.configs['flat/base'],
    {
        files: ['resources/js/**/*.{js,vue}'],
        languageOptions: {
            ecmaVersion: 'latest',
            sourceType: 'module',
            globals: {
                ...globals.browser,
                // The Control Panel assigns these to `window` before an add-on script runs.
                Statamic: 'readonly',
                __: 'readonly',
                cp_url: 'readonly',
            },
        },
        rules: {
            'no-undef': 'warn',
            'vue/no-dupe-keys': 'warn',
        },
    },
    {
        // Test files and tooling run in Node.
        files: ['**/*.test.js', 'scripts/**', '*.config.js'],
        languageOptions: { globals: { ...globals.node } },
    },
];
