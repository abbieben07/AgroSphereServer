import { defineConfig } from '@maizzle/framework'

export default defineConfig({
	root: 'mail/templates',
	content: ['**/*.vue'],
	output: {
		path: 'resources/views/mail',
		extension: 'blade.php',
	},
	static: {
		source: [],
	},
	components: {
		source: [{ path: 'mail/components', prefix: '', pathPrefix: false }],
	},
	server: {
		watch: ['mail/components/**/*.vue'],
	},
	css: {
		purge: true,
	},
	html: {
		decodeEntities: false,
		minify: false,
	},
	afterTransform({ html }) {
		return html.replaceAll('&gt;', '>').replaceAll('&quot;', '"').replaceAll('&#39;', "'").replaceAll('&amp;&amp;', '&&')
	},
})
