import vue from 'eslint-plugin-vue';
import globals from 'globals';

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
            'no-undef': 'error',
            'vue/no-dupe-keys': 'error',
        },
    },
    {
        // Test files and tooling run in Node.
        files: ['**/*.test.js', 'scripts/**', '*.config.js'],
        languageOptions: { globals: { ...globals.node } },
    },
];
