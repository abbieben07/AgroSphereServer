import { resolvePage } from './resolvePage'
import $ from 'jquery'
import 'jquery-migrate'

//@ts-ignore
import { Ziggy } from '@/js/ziggy'
import axios from '@/vue/utils/axios'
import { createInertiaApp, router } from '@inertiajs/vue3'
//import Emittery from 'emittery'
import Admin from '@/models/Admin'
import variables from '@/scss/variables.module.scss'
import useInitialPage from '@/vue/composables/useInitialPage'
import { useToast } from '@/vue/composables/useToast'
import AnimateOnScroll from '@/vue/directives/AnimateOnScroll'
import CountUpDirective from '@/vue/directives/CountUp'
import Overlay from '@/vue/directives/Overlay'
import Parallax from '@/vue/directives/Parallax'
import Particles from '@/vue/directives/Particles'
import Trianglify from '@/vue/directives/Trianglify'
import Tooltip from '@/vue/utils/Tooltip'
import BugsnagPerformance from '@bugsnag/browser-performance'
import Bugsnag from '@bugsnag/js'
import BugsnagPluginVue from '@bugsnag/plugin-vue'
import { configureEcho } from '@laravel/echo-vue'
import { isEmpty } from 'lodash'
import { configure } from 'vee-validate'
import { ZiggyVue } from 'ziggy-js'
import Gate from './gate'
import { error, Renderer } from './utils'

if (import.meta.env.VITE_REVERB_APP_KEY) configureEcho({
    broadcaster: 'reverb',
    // key: import.meta.env.VITE_REVERB_APP_KEY,
    // wsHost: import.meta.env.VITE_REVERB_HOST,
    // wsPort: import.meta.env.VITE_REVERB_PORT,
    // wssPort: import.meta.env.VITE_REVERB_PORT,
    // forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
    // enabledTransports: ['ws', 'wss'],
})

createInertiaApp({
    progress: {
        color: variables.secondary,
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
                    //'X-Custom-Header': 'value',
                },
            }
        },
    },
    title: (title) => `${title} | ${import.meta.env.VITE_APP_NAME || 'AgroSphere'}`,
    resolve: resolvePage,
    withApp(app) {
        const user = useInitialPage().props?.auth?.user as Admin | null
        const ziggyConfig = {
            ...Ziggy,
            url: typeof window !== 'undefined' ? window.location.origin : Ziggy.url,
        }

        app.use(ZiggyVue, ziggyConfig)
        const isTestingBuild = import.meta.env.VITE_APP_ENV === 'testing'

        if (import.meta.env.PROD && !isTestingBuild && !!import.meta.env.VITE_BUGSNAG_API_KEY) {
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

            const bugsnagVuePlugin = Bugsnag.getPlugin('vue')

            if (bugsnagVuePlugin) {
                app.use(bugsnagVuePlugin)
            }
        }

        if (import.meta.env.DEV) {
            //app.config.devtools = true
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
        //app.config.globalProperties.$sweet = SweetAlert
        //app.config.globalProperties.$emitter = new Emittery({ debug: { name: 'Emitter' } })
        app.config.globalProperties.$error = error

        app.directive('tooltip', Tooltip)
        app.directive('parallax', Parallax)
        app.directive('trianglify', Trianglify)
        app.directive('particles', Particles)
        app.directive('overlay', Overlay)
        app.directive('counter', CountUpDirective)
        app.directive('animate-on-scroll', AnimateOnScroll)
    },
})

router.on('navigate', () => {
    //console.log('Navigating to:', event.detail.page.url)
    // You can perform actions here, such as logging or analytics

    const flash = useInitialPage().props?.flash

    if (!isEmpty(flash)) {
        const message = flash?.message
        const type = flash?.type

        const icon = {
            success: 'fas fa-check-circle',
            error: 'fas fa-exclamation-circle',
            info: 'fas fa-info-circle',
            warning: 'fas fa-exclamation-triangle',
        }

        if (message) {
            useToast().showToast({
                message,
                type,
                icon: icon[type],
            })
        }
    }
})

$(() => {
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
            XDEBUG_SESSION: 'vsc',
        },
    })

    // Prevent duplicate delegated handlers across HMR reloads by namespacing and off() first
    $('body')
        .off('click.inertia-link')
        .on('click.inertia-link', 'inertia-link', (e) => {
            e.preventDefault()
            router.visit((e.currentTarget as HTMLAnchorElement).href)
        })

    $(document).ajaxError((event, xhr) => {
        if (xhr.status === 419) {
            window.location.reload()
        }
    })
})

configure({
    validateOnInput: false,
    validateOnChange: true,
})

window.ononline = () => useToast().success('You are online')
window.onoffline = () => useToast().error('You are offline')
