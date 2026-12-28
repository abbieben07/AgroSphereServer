import { BugsnagBuildReporterPlugin, BugsnagSourceMapUploaderPlugin } from '@bugsnag/vite-plugin-bugsnag'
import inertia from '@inertiajs/vite'
import { maizzle } from '@maizzle/framework'
import vue from '@vitejs/plugin-vue'
import vueJsx from '@vitejs/plugin-vue-jsx'
import laravel from 'laravel-vite-plugin'
import process from 'node:process'
import { fileURLToPath, URL } from 'node:url'
import { defineConfig, loadEnv } from 'vite'
import dynamicImport from 'vite-plugin-dynamic-import'
import Inspect from 'vite-plugin-inspect'
import manifestSRI from 'vite-plugin-manifest-sri'
import oxlintPlugin from 'vite-plugin-oxlint'
import { run } from 'vite-plugin-run'
import { viteStaticCopy } from 'vite-plugin-static-copy'
import VueDevTools from 'vite-plugin-vue-devtools'
//import Inspector from 'vite-plugin-vue-inspector'
import { VueMcp } from 'vite-plugin-vue-mcp'
//import { CKEditorExternalize } from './resources/plugins/vite-ckeditor-plugin'
//import obfuscatorPlugin from "vite-plugin-javascript-obfuscator"
//import removeConsole from "vite-plugin-remove-console"
//import { ngrok } from 'vite-plugin-ngrok'
//import basicSsl from '@vitejs/plugin-basic-ssl'
import mkcert from 'vite-plugin-mkcert'
import maizzleConfig from './maizzle.config.ts'

export default defineConfig(({ mode }) => {
	const env = loadEnv(mode, process.cwd(), '')
	const pestBrowser = process.env.PEST_BROWSER === '1'
	const skipBugsnagUpload = env.VITE_SKIP_BUGSNAG_UPLOAD === 'true'
	const browserTestBuild = mode === 'testing' || pestBrowser

	//console.log('VITE_APP_ENV', mode)
	const devPlugins = [
		/**
		 * ✅ Vue DevTools should come FIRST
		 * This ensures the devtools hook attaches before Vue compiles
		 */
		//ngrok('NGROK_AUTH_TOKEN_IN_HERE'),
		VueDevTools({
			appendTo: 'resources/ts/app.ts',
		}),

		oxlintPlugin(),
		VueMcp(),
		//Inspector({ vue: 3 }),
		Inspect(),
		...(pestBrowser ? [] : [mkcert()]),
		//basicSsl(),
	]

	const prodPlugins = [
		...(skipBugsnagUpload ? [] : [
			BugsnagBuildReporterPlugin({
				apiKey: env.VITE_BUGSNAG_API_KEY,
				appVersion: '1.0.0',
				releaseStage: env.VITE_APP_ENV,
				autoAssignRelease: true,
			}),

			BugsnagSourceMapUploaderPlugin({
				base: env.VITE_APP_URL + '/build/',
				apiKey: env.VITE_BUGSNAG_API_KEY ?? 'a',
				appVersion: '1.0.0',
				overwrite: true,
				publicPath: '/build/',
				mode: 'production',
			}),
		]),

		...(browserTestBuild ? [] : [
			/**
			 * Add Subresource Integrity (SRI) to manifest.json
			 */
			manifestSRI(),
		]),
		//removeConsole()
		// obfuscatorPlugin({
		//     options: {
		//         // your javascript-obfuscator options
		//         debugProtection: true,
		//         // ...  [See more options](https://github.com/javascript-obfuscator/javascript-obfuscator)
		//     },
		// }),
	]

	return {
		//envFile:
		plugins: [
			//...devPlugins,
			...(mode === '.' ? devPlugins : prodPlugins),
			...maizzle(maizzleConfig),
			run([
				{
					startup: true,
					build: true,
					name: 'Run Ziggy',
					run: ['php', 'artisan', 'ziggy:generate', '--types'],
					pattern: 'routes/web.php',
				},
				{
					startup: true,
					build: false,
					debounce: 100,
					name: 'Build Maizzle emails for Mailbook',
					run: ['bun', 'run', 'mail'],
					pattern: ['mail/components/**/*.vue', 'mail/templates/**/*.vue'],
				},
			]),
			laravel({
				input: ['resources/scss/app.scss', 'resources/ts/app.ts'],
				ssr: 'resources/ts/ssr.ts',
				refresh: ['resources/views/**', 'routes/**'],
			}),
			vue({
				template: {
					compilerOptions: {
						isCustomElement: (tag) => tag === 'file-pond',
					},
					transformAssetUrls: {
						base: null,
						includeAbsolute: false,
					},
				},
				script: {
					refSugar: true,
				},
			}),
			vueJsx({
				babelPlugins: [['@babel/plugin-proposal-decorators', { legacy: true }], '@babel/plugin-transform-typescript', ['@babel/plugin-transform-class-properties', { loose: true }]],
			}),
			inertia({}),
			dynamicImport(),
			//CKEditorExternalize(),
			viteStaticCopy({
				targets: [
					{
						src: 'node_modules/@pdftron/pdfjs-express-viewer/public/',
						dest: 'vendor/',
						rename: { stripBase: 1 },
					},
					{
						src: 'node_modules/@nutrient-sdk/viewer/dist/nutrient-viewer-lib',
						dest: 'vendor/',
						rename: { stripBase: 1 },
					},
					{
						src: 'node_modules/dwt/dist/src',
						dest: 'vendor/',
						rename: { stripBase: 1 },
					},
				],
			}),
		],

		resolve: {
			alias: {
				//'vue$': 'vue/dist/vue.esm-bundler.js',
				'@': fileURLToPath(new URL('./resources', import.meta.url)),
				'^~': fileURLToPath(new URL('./node_modules', import.meta.url)),
			},
		},

		optimizeDeps: {
			include: ['lodash', 'pdfjs-dist/build/pdf.worker.min.mjs', 'bootstrap'],
			exclude: ['@napi-rs/canvas', '@napi-rs/canvas-darwin-arm64', 'pdfjs-dist', 'unpdf', '@mkholt/pdf-thumbnail'],
		},

		css: {
			preprocessorOptions: {
				scss: {
					quietDeps: true,
					silenceDeprecations: ['import', 'global-builtin'],
					api: 'modern-compiler',
				},
			},
		},
		dev: {
			sourcemap: {
				css: true,
			},
		},
		build: {
			sourcemap: true,
		},
		server: {
			https: !pestBrowser,
			host: 'localhost',
		},
	}
})
