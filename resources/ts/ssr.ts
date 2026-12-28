//@ts-ignore
import { Ziggy } from '@/js/ziggy'
import { MoneyData } from '@/models/Money'
import User from '@/models/User'
import Gate from '@/ts/gate'
import Form from '@/vue/components/Form.vue'
import Step from '@/vue/components/Step.vue'
import { useToast } from '@/vue/composables/useToast'
import Tooltip from '@/vue/utils/Tooltip'
import BugsnagPerformance from '@bugsnag/browser-performance'
import Bugsnag from '@bugsnag/js'
import BugsnagPluginVue from '@bugsnag/plugin-vue'
import { createInertiaApp, router } from '@inertiajs/vue3'
import createServer from '@inertiajs/vue3/server'
import { alpha, alpha_dash, alpha_num, alpha_spaces, confirmed, email, integer, length, max, max_value, min, min_value, numeric, required } from '@vee-validate/rules'
import axios, { AxiosError } from 'axios'
//import 'bootstrap-notify'
// import $ from 'jquery'
import Cookie from 'js-cookie'
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers'
import parsePhoneNumberFromString, { isValidPhoneNumber } from 'libphonenumber-js'
import { defineRule } from 'vee-validate'
import { capitalize, createSSRApp, h } from 'vue'
import { ZiggyVue } from 'ziggy-js'

// import 'bootstrap-notify'
// import 'jquery-migrate'

//@ts-ignore
import AnimateOnScroll from '@/vue/directives/AnimateOnScroll'
import CountUpDirective from '@/vue/directives/CountUp'
import Overlay from '@/vue/directives/Overlay'
import Parallax from '@/vue/directives/Parallax'
import Particles from '@/vue/directives/Particles'
import Trianglify from '@/vue/directives/Trianglify'
//import Emittery from 'emittery'
import { renderToString } from '@vue/server-renderer'
import { DateTime } from 'luxon'
import { QuillDeltaToHtmlConverter } from 'quill-delta-to-html'

// Expose jQuery globally for legacy plugins

//window.jQuery = window.$ = $
const pages = import.meta.env.PROD ? import.meta.glob('../pages/**/*.vue') : import.meta.glob('../pages/**/*.vue', { eager: true })

createServer((_page) =>
	createInertiaApp({
		progress: {
			color: '#CCCCCC',
			includeCSS: true,
		},
		defaults: {
			form: {
				recentlySuccessfulDuration: 5000,
			},
			prefetch: {
				cacheFor: '1m',
				hoverDelay: 150,
			},
			visitOptions: (_href, options) => {
				return {
					headers: {
						...options.headers,
						'X-Custom-Header': 'value',
					},
				}
			},
			future: {
				useScriptElementForInitialPage: true,
			},
		},
		title: (title) => `${title} | LGHGR`,
		//@ts-ignore
		render: renderToString,
		//@ts-ignore
		resolve: (name) => resolvePageComponent(`../pages/${name}`, pages),
		//@ts-ignore
		setup({ el, App, props, plugin }) {
			const app = createSSRApp({ render: () => h(App, props) })
			// @ts-ignore
			const message = props.initialPage.props?.flash?.message

			if (message) {
				useToast().showToast({
					message,
					type: 'info',
					icon: 'fas fa-exclamation-circle',
				})
			}

			//@ts-ignore
			const user = props.initialPage.props?.auth?.user as User
			app.use(plugin)
			app.use(ZiggyVue, Ziggy)
			if (import.meta.env.PROD) {
				Bugsnag.start({
					apiKey: import.meta.env.VITE_BUGSNAG_API_KEY,
					plugins: [new BugsnagPluginVue()],
					enabledReleaseStages: ['production', 'development', 'staging'],
					releaseStage: import.meta.env.VITE_APP_ENV,
					user: {
						id: user?.id.toString(),
						name: user?.fullname,
						email: user?.email,
						//role: user?.role,
					},
				})
				BugsnagPerformance.start({
					apiKey: import.meta.env.VITE_BUGSNAG_API_KEY,
					releaseStage: import.meta.env.VITE_APP_ENV,
				})
				//@ts-ignore
				app.use(Bugsnag?.getPlugin('vue'))
			}

			if (import.meta.env.DEV) {
				app.config.devtools = true
				app.config.performance = true
			}

			//Emittery.isDebugEnabled = import.meta.env.VITE_APP_DEBUG

			app.config.globalProperties.$auth = {
				user,
				gate: new Gate(user),
			}
			//@ts-ignore
			//app.config.globalProperties.oneui = new Theme()
			//@ts-ignore
			app.config.globalProperties.$http = axios
			app.config.globalProperties.$render = Renderer
			app.config.globalProperties.$router = router
			//app.config.globalProperties.$sweet = SweetAlert
			//app.config.globalProperties.$emitter = new Emittery({ debug: { name: 'Emitter' } })
			app.config.globalProperties.$error = error

			app.directive('tooltip', Tooltip)
			app.directive('parallax', Parallax)
			app.directive('trianglify', Trianglify)
			app.directive('particles', Particles)
			app.directive('overlay', Overlay)
			app.directive('count-up', CountUpDirective)
			app.directive('animate-on-scroll', AnimateOnScroll)

			if (import.meta.env.VITE_APP_ENV === 'local') {
				const mountPoint = document.querySelector('#app')
				// @ts-ignore
				if (mountPoint && mountPoint?.__vue_app__ !== undefined) {
					// @ts-ignore
					//mountPoint.__vue_app__?.unmount()
					return
				}
			}

			// DEVTOOLS DEBUGGING

			app.mount(el)

			if (import.meta.env.DEV) {
				initDevtools(app)
			}
		},
	}),
)

const initDevtools = (app) => {
	// @ts-ignore
	const hook = window.__VUE_DEVTOOLS_GLOBAL_HOOK__

	if (!hook) {
		console.warn('Vue Devtools hook not found')
		return
	}

	try {
		// Prevent duplicate registration
		const alreadyRegistered = Array.isArray(hook.apps) && hook.apps.includes(app)
		if (!alreadyRegistered) {
			hook.emit('app:init', app, app.version, {
				Fragment: Symbol.for('v-fgt'),
				Text: Symbol.for('v-txt'),
				Comment: Symbol.for('v-cmt'),
				Static: Symbol.for('v-stc'),
			})
			// @ts-ignore
			window.__VUE_APP__ = app
			console.info('Vue Devtools manually connected')
		} else {
			console.info('Vue Devtools already registered for this app')
		}
	} catch (e) {
		console.error('Failed to connect Vue Devtools', e)
	}
}

axios.defaults.baseURL = import.meta.env.VITE_APP_URL
if (import.meta.env.VITE_APP_DEBUG) {
	Cookie.set('XDEBUG_SESSION', 'start')
	axios.defaults.headers.common['XDEBUG_SESSION'] = 'vsc'
}

// axios.interceptors.response.use(
// 	(response) => response.data,
// 	(error) => {
// 		if (error.response && 419 === error.response.status) {
// 			window.location.reload()
// 		}

// 		return Promise.reject(error)
// 	},
// )
//axios.defaults.headers.common['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? ''

// $(() => {
// 	$.ajaxSetup({
// 		headers: {
// 			'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
// 			XDEBUG_SESSION: 'vsc',
// 		},
// 	})

// 	// Prevent duplicate delegated handlers across HMR reloads by namespacing and off() first
// 	$('body')
// 		.off('click.inertia-link')
// 		.on('click.inertia-link', 'inertia-link', (e) => {
// 			e.preventDefault()
// 			router.visit((e.currentTarget as HTMLAnchorElement).href)
// 		})
// })

export const error = (e: AxiosError | Error, view?: ViewModel, _toast?: boolean) => {
	console.error(e)

	if (view && typeof view.message !== 'undefined') {
		// @ts-ignore
		view.message = e.response?.data?.message
	}

	if (view?.steps) {
		for (let step of view.steps) {
			// @ts-ignore
			step?.form?.setErrors(e.response?.data?.errors)
		}
	}

	if (view?.form) {
		// @ts-ignore
		view.form.setErrors(e.response?.data?.errors)
	}

	//if (toast) {
	useToast().showToast({
		//@ts-ignore
		message: e.response?.data?.message,
		type: 'error',
		icon: 'fas fa-exclamation-triangle',
	})
	//}
}

interface ViewModel {
	message: string
	form?: InstanceType<typeof Form>
	steps?: InstanceType<typeof Step>[]
}

export const Renderer = {
	date: (value?: string): string => (parseToDateTime(value).isValid ? parseToDateTime(value).toFormat('MMMM d, yyyy') : 'N/A'),
	datetime: (value?: string): string => (parseToDateTime(value).isValid ? parseToDateTime(value).toFormat('MMMM d, yyyy h:mm a') : 'N/A'),
	bool: (value?: boolean): string => (value ? 'Yes' : 'No'),
	enum: (value: string): string => label(value),
	money: (value: MoneyData | number | string, currency: string = 'NGN'): string => {
		if (typeof value === 'number') {
			return (value / 100)?.toLocaleString('en-NG', { style: 'currency', currency })
		} else if (typeof value === 'string') {
			return (Number(value) / 100)?.toLocaleString('en-NG', { style: 'currency', currency })
		} else if (typeof value === 'object') {
			return value.formatted
		} else {
			return '<i>N/A</i>'
		}
	},
	phone: (value: string): string => parsePhoneNumberFromString(value)?.formatInternational() ?? '<i>N/A</i>',
	capitalize: (value: string): string => capitalize(value),
	label: (value: string): string => label(value),
	number: (value: number, decimals = 1, useWords = false, symbol = 't'): string => metricNumber(value, decimals, useWords, symbol),
	content: (data): string => (data?.ops ? new QuillDeltaToHtmlConverter(data.ops).convert() : ''),
}

export function metricNumber(value: number, decimals = 1, useWords = false, symbol = 't'): string {
	if (!isFinite(value)) {
		return String(value)
	}

	const negative = value < 0
	let val = Math.abs(value)

	if (val < 1000) {
		// format and trim trailing zeros and optional decimal point
		const smallFormatted = val.toFixed(decimals).replace(/\.?0+$/, '')
		return (negative ? '-' : '') + smallFormatted + symbol
	}

	const units = ['', 'k', 'M', 'G', 'T', 'P', 'E']
	const words = ['', 'kilo', 'mega', 'giga', 'tera', 'peta', 'exa']

	let idx = 0
	while (val >= 1000 && idx < units.length - 1) {
		val = val / 1000
		idx++
	}

	// format with the requested decimals, trim trailing zeros
	const factor = Math.pow(10, decimals)
	const rounded = Math.round(val * factor) / factor
	const formatted = rounded.toFixed(decimals).replace(/\.?0+$/, '')

	const suffix = useWords ? words[idx] : units[idx]
	const spacer = useWords && suffix ? ' ' : ''

	return (negative ? '-' : '') + formatted + spacer + suffix + symbol
}

export const label = (value: string) =>
	value
		.split('_')
		.map((word) => word.charAt(0).toUpperCase() + word.slice(1))
		.join(' ')

defineRule('length', length)
defineRule('numeric', numeric)
defineRule('required', required)
defineRule('email', email)
defineRule('confirmed', confirmed)
defineRule('max_value', max_value)
defineRule('max', max)
defineRule('min_value', min_value)
defineRule('min', min)
defineRule('alpha_spaces', alpha_spaces)
defineRule('alpha_dash', alpha_dash)
defineRule('alpha_num', alpha_num)
defineRule('alpha', alpha)
defineRule('integer', integer)
defineRule('phone', (value) => isValidPhoneNumber(value))
defineRule('date', (value, [format]) => (!value ? true : !format ? parseToDateTime(value).isValid : DateTime.fromFormat(value, format).isValid))
defineRule('requiredIf', (value, [target]) => {
	if (!target && !!value) {
		return 'This field is required'
	}
	return true
})
defineRule('requiredWith', (value: string, [target]) => {
	if (!value && !target) {
		return 'This field is required'
	}
	return true
})

defineRule('string', (value) => {
	if (typeof value !== 'string') {
		return 'This field must be a string'
	}
	return true
})
defineRule('optional', () => true)
defineRule('ratio', (value, data) => {
	if (!value || value == 0 || value === '') {
		return true
	}
	const total = data.reduce((sum, item) => sum + (Number(item) || 0), 0)

	if (total != 100) {
		return 'The total ratio must equal 100%'
	}
	return true
})

// Small helper to robustly parse several common date formats into a Luxon DateTime
function parseToDateTime(value?: string): DateTime {
	if (!value) return DateTime.invalid('empty')

	// Try ISO first
	let dt = DateTime.fromISO(value)
	if (dt.isValid) return dt

	// Try RFC2822
	dt = DateTime.fromRFC2822(value)
	if (dt.isValid) return dt

	// Try SQL
	dt = DateTime.fromSQL(value)
	if (dt.isValid) return dt

	// Fallback to JS Date parsing
	const js = new Date(value)
	if (!isNaN(js.getTime())) {
		return DateTime.fromJSDate(js)
	}

	return DateTime.invalid('unparseable')
}
