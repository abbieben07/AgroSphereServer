import vue from "@vitejs/plugin-vue"
import { fileURLToPath, URL } from "node:url"
import { defineConfig } from "vitest/config"

export default defineConfig({
    plugins: [vue()],
    resolve: {
        alias: {
            "@": fileURLToPath(new URL("./resources", import.meta.url)),
            "https://newwebpay.interswitchng.com/inline-checkout.js": fileURLToPath(new URL("./tests/mocks/empty.ts", import.meta.url)),
            "https://login.remita.net/payment/v1/remita-pay-inline.bundle.js": fileURLToPath(new URL("./tests/mocks/empty.ts", import.meta.url)),
        },
    },
    test: {
        name: "vue-unit",
        environment: "jsdom",
        globals: true,
        setupFiles: ["./vitest.setup.ts"],
        include: [
            "tests/unit/**/*.{test,spec}.ts",
            "tests/unit/**/*.{test,spec}.tsx",
            "tests/Unit/**/*.{test,spec}.ts",
            "tests/Unit/**/*.{test,spec}.tsx",
        ],
        coverage: {
            provider: "v8",
            reportsDirectory: "storage/test-coverage/vitest",
            reporter: ["text", "html"],
        },
        restoreMocks: true,
        clearMocks: true,
    },
})
