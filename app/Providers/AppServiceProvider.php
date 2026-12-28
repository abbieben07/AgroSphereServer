<?php

namespace App\Providers;

use App\Faker\GeoProvider;
use App\Faker\QuillProvider;
use Bugsnag\BugsnagLaravel\Facades\Bugsnag;
use Database\Seeders\UserSeeder;
use Faker\Generator;
use Illuminate\Foundation\DevCommands;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\ParallelTesting;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Knuckles\Scribe\Commands\GenerateDocumentation;
use Knuckles\Scribe\Scribe;
use Laravel\Doctor\Facades\Doctor;
use Laravel\Dusk\DuskServiceProvider;
use Laravel\Pulse\Entry;
use Laravel\Pulse\Facades\Pulse;
use Laravel\Pulse\Value;
use Spatie\LaravelPdf\Enums\Format;
use Spatie\LaravelPdf\Facades\Pdf;
use Symfony\Component\HttpFoundation\Request;
use Throwable;
use Vendor\Package\Diagnostics\HorizonIsRunning;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        // $this->app->register(MacroServiceProvider::class);

        if (config("telescope.enabled")) {
            $this->app->register(\Laravel\Telescope\TelescopeServiceProvider::class);
            $this->app->register(TelescopeServiceProvider::class);
        }

        // if ($this->app->environment("production")) {
        //     Event::listen(MigrationsStarted::class, fn () => DB::statement("SET SESSION sql_require_primary_key = 0;"));
        //     Event::listen(MigrationsEnded::class, fn () => DB::statement("SET SESSION sql_require_primary_key = 1;"));
        // }

        if ($this->app->environment("local", "testing", "dusk")) {
            $this->app->register(DuskServiceProvider::class);
        }

        Pulse::filter(fn (Entry|Value $entry) => ! auth()->user()?->isAdmin() ?? false);
        Pulse::handleExceptionsUsing(function ($e) {
            Log::debug("An exception happened in Pulse", [
                "message" => $e->getMessage(),
                "stack"   => $e->getTraceAsString(),
            ]);
        });

    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        JsonResource::withoutWrapping();
        fake()->addProvider(new QuillProvider(app(Generator::class)));
        fake()->addProvider(new GeoProvider(app(Generator::class)));

        // Doctor::diagnostic(HorizonIsRunning::class);

        Pdf::default()
            ->headerView("pdf.partials.header", [
                "documentTitle" => "Document",
            ])
            ->footerView("pdf.partials.footer")
            ->format(Format::A4)
            ->margins(28, 15, 22, 15);

        if ($this->app->environment(["production", "development", "staging"])) {
            URL::forceScheme("https");
        }

        // Bugsnag::setAutoCaptureSessions(true);

        if (class_exists(Scribe::class)) {
            Scribe::bootstrap(
                function (GenerateDocumentation $command) {
                    app()->loadEnvironmentFrom(".env.docs");
                    Artisan::call("migrate:fresh --env=docs");
                    Artisan::call("db:seed --env=docs");
                });
            Scribe::beforeResponseCall(function (Request $request) {
                app()->loadEnvironmentFrom(".env.docs");
                DB::beginTransaction();

                /** @var string */
                $token = Cache::rememberForever("token", fn () => UserSeeder::user()->createToken("docs")->plainTextToken);

                $request->headers->set("Authorization", "Bearer $token");
                $request->server->set("HTTP_AUTHORIZATION", "Bearer $token");
            });
            Scribe::afterResponseCall(fn () => DB::rollBack());
        }

        // Register a lightweight SQLite shim for PostGIS functions when running tests.
        // Some test seeders insert EWKB geometry values using ST_GeomFromEWKB which
        // is provided by PostGIS. When running tests with the sqlite driver (fast,
        // in-memory), sqlite doesn"t provide this function and inserts fail. To
        // keep tests fast and runnable without a PostGIS DB, register a no-op
        // implementation for ST_GeomFromEWKB in the SQLite PDO connection. This
        // only runs in testing/dusk environments and when the configured DB is
        // sqlite.
        if ($this->app->environment("testing", "dusk") && config("database.default") === "sqlite") {
            try {
                $pdo = DB::getPdo();
                if (is_object($pdo) && method_exists($pdo, "sqliteCreateFunction")) {
                    // Create a no-op function that returns NULL so INSERTs succeed.
                    $pdo->sqliteCreateFunction("ST_GeomFromEWKB", function ($wkb = null) {
                        return null;
                    });
                }
            } catch (Throwable $e) {
                // Don"t block app bootstrap if this fails; tests will surface the
                // original error. We keep this silent to avoid noisy logs.
            }
        }

        DevCommands::artisan("schedule:work", "scheduler");

        // DevCommands::artisan("serve --host=app.lghgr.local --port=8000", "server");
        DevCommands::artisan("pail --timeout=0", "logs");
        // DevCommands::node("bun dev", "vite");
        // DevCommands::artisan()
        // DevCommands::artisan("horizon", "queue");

        DevCommands::except("reverb", "queue", "server");

        ParallelTesting::setUpProcess(function (string $token): void {
            $database = database_path("testing-worker-{$token}.sqlite");

            File::ensureDirectoryExists(dirname($database));

            File::delete([
                $database,
                "{$database}-journal",
                "{$database}-shm",
                "{$database}-wal",
            ]);

            File::put($database, "");
        });

        ParallelTesting::setUpTestCase(function (string $token): void {
            $database = database_path("testing-worker-{$token}.sqlite");

            putenv("APP_ENV=testing");
            putenv("DB_CONNECTION=sqlite");
            putenv("DB_DATABASE={$database}");

            $_ENV["APP_ENV"]       = "testing";
            $_ENV["DB_CONNECTION"] = "sqlite";
            $_ENV["DB_DATABASE"]   = $database;

            $_SERVER["APP_ENV"]       = "testing";
            $_SERVER["DB_CONNECTION"] = "sqlite";
            $_SERVER["DB_DATABASE"]   = $database;

            config([
                "app.env"                              => "testing",
                "database.default"                     => "sqlite",
                "database.connections.sqlite.database" => $database,
            ]);

            DB::purge("sqlite");
            DB::reconnect("sqlite");
        });

        ParallelTesting::tearDownProcess(function (string $token): void {
            $database = database_path("testing-worker-{$token}.sqlite");

            File::delete([
                $database,
                "{$database}-journal",
                "{$database}-shm",
                "{$database}-wal",
            ]);
        });
    }
}
