import { config } from "@vue/test-utils"
import { router } from "@inertiajs/vue3"
import { afterEach, beforeEach, vi } from "vitest"

beforeEach(() => {
    vi.spyOn(router, "visit").mockImplementation(() => {})
    vi.spyOn(router, "reload").mockImplementation(() => {})
})

config.global.stubs = {
    ...(config.global.stubs),
    Teleport: true,
    Transition: false,
    InertiaLink: {
        template: "<a data-test='inertia-link'><slot /></a>",
    },
    Link: {
        template: "<a data-test='link'><slot /></a>",
    },
}

config.global.mocks = {
    ...(config.global.mocks),
    route: (name: string) => `/${name}`,
    $http: {
        get: vi.fn(),
        post: vi.fn(),
        put: vi.fn(),
        patch: vi.fn(),
        delete: vi.fn(),
    },
}

if (!globalThis.ResizeObserver) {
    globalThis.ResizeObserver = class ResizeObserver {
        observe(): void { }

        unobserve(): void { }

        disconnect(): void { }
    }
}

if (!globalThis.IntersectionObserver) {
    globalThis.IntersectionObserver = class IntersectionObserver {
        root = null

        rootMargin = "0px"

        thresholds = [0]

        disconnect(): void { }

        observe(): void { }

        takeRecords(): IntersectionObserverEntry[] {
            return []
        }

        unobserve(): void { }
    }
}

afterEach(() => {
    vi.restoreAllMocks()
})
