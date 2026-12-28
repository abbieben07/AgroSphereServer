/// <reference types="vite/client" />

interface ImportMetaEnv {
    readonly VITE_APP_URL: string
    readonly VITE_APP_NAME: string
    readonly VITE_APP_ENV: string
    readonly VITE_APP_DEBUG: boolean

    readonly VITE_RECAPTCHA_KEY: string
    readonly VITE_RECAPTCHA: boolean

    readonly VITE_BUGSNAG_API_KEY: string
    readonly VITE_GRAVATAR_API: string

    readonly VITE_FLW: string
    readonly VITE_PAYSTACK: string
    readonly VITE_MONNIFY: string
    readonly VITE_CREDO: string
    readonly VITE_COUPON: string

    readonly VITE_PAYSTACK_PUBLIC_KEY: string
    readonly VITE_FLW_PUBLIC_KEY: string
    readonly VITE_MONNIFY_PUBLIC_KEY: string
    readonly VITE_REMITTA_API_KEY: string
    readonly VITE_CREDO_API_KEY: string

    readonly VITE_PUSHER_APP_ID: string
    readonly VITE_PUSHER_APP_KEY: string
    readonly VITE_PUSHER_APP_CLUSTER: string

    readonly VITE_REVERB_APP_KEY: string
    readonly VITE_REVERB_HOST: string
    readonly VITE_REVERB_PORT: string
    readonly VITE_REVERB_SCHEME: string

    readonly VITE_PDF_ENGINE: string
    readonly VITE_GEOAPIFY_API: string
    readonly VITE_FILEPOND_PDF_PREVIEW: string
}

interface ImportMeta {
    readonly env: ImportMetaEnv
}

interface ViteTypeOptions {
    strictImportMetaEnv: unknown
}
