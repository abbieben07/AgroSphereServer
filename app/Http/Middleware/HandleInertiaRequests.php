<?php

namespace App\Http\Middleware;

use Diglactic\Breadcrumbs\Breadcrumbs;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that"s loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = "app";

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return array_merge(parent::share($request), [
            "flash" => [
                "message"    => fn () => $request->session()->get("message"),
                "type"       => fn () => $request->session()->get("type"),
                "action"     => fn () => $request->session()->get("action"),
                "label"      => fn () => $request->session()->get("label"),
            ],
            "auth.user"     => fn () => $request->user()?->toResource() ?: null,
            "url"           => fn () => $request->session()->get("url"),
            "csrf_token"    => fn () => csrf_token(),
            "breadcrumbs"   => fn () => Breadcrumbs::generate(),
        ]);
    }
}
