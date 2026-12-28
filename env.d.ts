/// <reference types="vite/client" />

interface ImportMetaEnv {
	readonly VITE_APP_URL: string
	readonly VITE_APP_NAME: string
	readonly VITE_APP_ENV: string
	readonly VITE_RECAPTCHA_KEY: string
	readonly VITE_RECAPTCHA: boolean
	readonly VITE_APP_DEBUG: boolean
	readonly VITE_BUGSNAG_API_KEY: string
	readonly VITE_FLARE_API_KEY: string
	readonly VITE_PDF_ENGINE: string
	// more env variables...
}

interface ImportMeta {
	readonly env: ImportMetaEnv
}
