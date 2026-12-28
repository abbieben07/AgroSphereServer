import js from '@eslint/js'
import vueParser from 'vue-eslint-parser'
import vuePlugin from 'eslint-plugin-vue'
import tsPlugin from '@typescript-eslint/eslint-plugin'
import tsParser from '@typescript-eslint/parser'
import jqueryPlugin from 'eslint-plugin-jquery'

const vueRules = vuePlugin.configs['vue3-recommended']?.rules || {}
const tsRules = tsPlugin.configs?.recommended?.rules || {}
const jsRules = js.configs?.recommended?.rules || {}
const jqueryRules = jqueryPlugin.configs?.recommended?.rules || {}

export default [
    {
        ignores: [
            '**/node_modules/**',
            '**/dist/**',
            '**/build/**',
            '**/public/**',
            '**/bootstrap/**',
            '**/theme/**',
            '**/vendor/**',
            '**/storage/**',
        ],
    },
    {
        files: ['**/*.{js,mjs,cjs,ts,tsx,jsx,vue}'],
        languageOptions: {
            parser: vueParser,
            parserOptions: {
                parser: tsParser,
                sourceType: 'module',
                ecmaVersion: 'latest',
                ecmaFeatures: {
                    jsx: true,
                    legacyDecorators: true,
                },
            },
            globals: {
                window: 'readonly',
                document: 'readonly',
                navigator: 'readonly',
                jQuery: 'readonly',
                $: 'readonly',
                __static: 'readonly',
                alert: 'readonly',
                HTMLElement: 'readonly',
                HTMLCanvasElement: 'readonly',
                CanvasRenderingContext2D: 'readonly',
                location: 'readonly',
                console: 'readonly',
                ApexCharts: 'readonly',
                AbortController: 'readonly',
                AudioContext: 'readonly',
                Blob: 'readonly',
                Buffer: 'readonly',
                DragEvent: 'readonly',
                Dropzone: 'readonly',
                Entry: 'readonly',
                Event: 'readonly',
                File: 'readonly',
                FileReader: 'readonly',
                FormData: 'readonly',
                HTMLAnchorElement: 'readonly',
                HTMLAudioElement: 'readonly',
                HTMLButtonElement: 'readonly',
                HTMLDivElement: 'readonly',
                HTMLFormElement: 'readonly',
                HTMLHeadElement: 'readonly',
                HTMLIFrameElement: 'readonly',
                HTMLImageElement: 'readonly',
                HTMLInputElement: 'readonly',
                HTMLSelectElement: 'readonly',
                HTMLTableElement: 'readonly',
                HTMLUListElement: 'readonly',
                HTMLVideoElement: 'readonly',
                Image: 'readonly',
                IntersectionObserver: 'readonly',
                KeyboardEvent: 'readonly',
                MediaRecorder: 'readonly',
                MediaStream: 'readonly',
                Option: 'readonly',
                RmPaymentEngine: 'readonly',
                SVGElement: 'readonly',
                URL: 'readonly',
                clearInterval: 'readonly',
                fetch: 'readonly',
                grecaptcha: 'readonly',
                localStorage: 'readonly',
                setInterval: 'readonly',
                setTimeout: 'readonly',
            },
        },
        plugins: {
            vue: vuePlugin,
            '@typescript-eslint': tsPlugin,
            jquery: jqueryPlugin,
        },
        rules: {
            ...jsRules,
            ...vueRules,
            ...tsRules,
            ...jqueryRules,
            'vue/max-attributes-per-line': [
                'error',
                {
                    singleline: {
                        max: 30,
                    },
                    multiline: {
                        max: 30,
                    },
                },
            ],
            'vue/html-indent': 'off',
            'vue/singleline-html-element-content-newline': [
                'error',
                {
                    ignoreWhenNoAttributes: true,
                    ignoreWhenEmpty: true,
                    ignores: ['pre', 'textarea', 'button', 'span', 'a', 'router-link', 'TextArea', 'Phone', 'Datepicker', 'p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'li', 'abbr', 'option', 'mark', 'label', 'Tab', 'Alert', 'Row', 'Col', 'output'],
                },
            ],
            'vue/html-self-closing': [
                'error',
                {
                    html: {
                        void: 'any',
                        normal: 'any',
                        component: 'any',
                    },
                    svg: 'always',
                    math: 'always',
                },
            ],
            'vue/comment-directive': 'off',
            'vue/multiline-html-element-content-newline': 'off',
            'no-unused-vars': 'off',
            '@typescript-eslint/no-unused-vars': 'off',
            '@typescript-eslint/no-explicit-any': 'off',
            '@typescript-eslint/ban-ts-comment': 'off',
            '@typescript-eslint/no-empty-object-type': 'off',
        },
    },
    {
        files: ['**/__tests__/*.{j,t}s?(x)', '**/tests/unit/**/*.spec.{j,t}s?(x)'],
        languageOptions: {
            globals: {
                jest: 'readonly',
            },
        },
    },
]
