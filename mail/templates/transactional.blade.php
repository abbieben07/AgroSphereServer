<x-main>
    <x-header>
        <fill:title>
            <h1 class="text-2xl font-bold text-gray-900 text-center">
                @yield('title')
            </h1>
        </fill:title>
    </x-header>
    <x-banner />
    <x-spacer />
    <x-content>
        @yield('content')
    </x-content>
    <x-spacer />
    <x-footer />
</x-main>
