<?php

use App\Http\Middleware\EnsureEmailIsVerified;
use App\Http\Middleware\EnsurePasswordSetup;
use App\Http\Middleware\EnsureRecaptcha;
use App\Http\Middleware\EnsureSecurity;
use App\Http\Middleware\EnsureSuspension;
use App\Http\Middleware\EnsureTeamHasActivated;
use App\Http\Middleware\EnsureTeamHasSetup;
use App\Http\Middleware\EnsureTeamHasSubscribed;
use App\Http\Middleware\HandleInertiaRequests;
use Bugsnag\BugsnagLaravel\OomBootstrapper;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\HandleCors;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

if (($_SERVER['APP_ENV'] ?? null) !== 'testing') {
    (new OomBootstrapper)->bootstrap();
}

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        api: __DIR__ . '/../routes/api.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->statefulApi();
        $middleware->redirectUsersTo("/");
        $middleware->trimStrings(except: ['summary.ops.*.insert']);

        $middleware->web(append: [
            HandleCors::class,
            EnsureSuspension::class,
            HandleInertiaRequests::class,
        ])
            ->trustProxies(at: '*', headers: Symfony\Component\HttpFoundation\Request::HEADER_X_FORWARDED_FOR |
                Symfony\Component\HttpFoundation\Request::HEADER_X_FORWARDED_HOST |
                Symfony\Component\HttpFoundation\Request::HEADER_X_FORWARDED_PORT |
                Symfony\Component\HttpFoundation\Request::HEADER_X_FORWARDED_PROTO |
                Symfony\Component\HttpFoundation\Request::HEADER_X_FORWARDED_AWS_ELB
            )
            ->preventRequestForgery([
                '/webhook/*',
                '/password/setup/*',
            ])
            ->alias([
                'verified'       => EnsureEmailIsVerified::class,
                // 'setup'          => EnsureTeamHasSetup::class,
                // 'activated'      => EnsureTeamHasActivated::class,
                'suspension'     => EnsureSuspension::class,
                // 'subscribed'     => EnsureTeamHasSubscribed::class,
                'password.setup' => EnsurePasswordSetup::class,
                'recaptcha'      => EnsureRecaptcha::class,
                'security'       => EnsureSecurity::class,
            ]);

    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->shouldRenderJsonWhen(fn (Request $request, Throwable $exception): bool => $request->is("api/*") || $request->expectsJson());
        $exceptions->dontFlash(["code", "gid", "address", "organization", "password", "password_confirmation", "current_password"]);
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            if (! $request->is("api/*") && ! app()->environment(['local'])) {
                if (in_array($response->getStatusCode(), [500, 404, 403]) && ! $request->expectsJson() && ! $response->isRedirection()) {
                    return inertia('Error', [
                        'status' => $response->getStatusCode(),
                    ])
                        ->toResponse($request)
                        ->setStatusCode(code: $response->getStatusCode());
                } elseif (in_array($response->getStatusCode(), [503]) && ! $request->expectsJson() && ! $response->isRedirection()) {
                    return inertia('Maintenance', [
                        'status' => $response->getStatusCode(),
                    ])
                        ->toResponse($request)
                        ->setStatusCode(code: $response->getStatusCode());
                } elseif ($response->getStatusCode() === 419) {
                    return back()->with([
                        'message' => 'The page expired, please try again.',
                    ]);
                }
            }

            return $response;
        });
    })
    ->create();
