<?php

namespace App\Custom;

use App\Http\Controllers\ActivityController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class Router
{
    public static function routes(string $name, string $controller, array $options = []): void
    {
        $singular = Str::singular($name);
        // Some words (e.g. "gas") pluralize/singularize oddly in the inflector
        // ("gas" -> singular "ga"). If the computed singular looks wrong
        // (very short), fall back to the provided name to keep route names
        // and parameters sensible (e.g. use "gas" rather than "ga").
        if (empty($singular) || strlen($singular) < 3) {
            $singular = $name;
        }

        $plural  = Str::plural($name);
        $binding = $options["binding"] ?? "slug";
        $param   = $binding === "id" ? "{" . $singular . "}" : "{" . $singular . ":" . $binding . "}";

        Route::name("{$singular}.")
            ->controller($controller)
            ->group(function () use ($singular, $plural, $param, $options, $controller): void {
                // --- Collection Routes (e.g., /admins) ---
                Route::get($plural, "groupPage")->name("page.group");

                if (isset($options["pages"]) && is_callable($options["pages"])) {
                    Route::prefix($singular)->name("page.")->group($options["pages"]);
                }
                if (isset($options["ajax"]) && is_callable($options["ajax"])) {
                    Route::prefix($singular)->name("ajax.")->group($options["ajax"]);
                }

                // --- Singular/Member Routes (e.g., /admin) ---
                Route::prefix($singular)->group(function () use ($param, $options, $controller): void {
                    Route::match(["GET", "HEAD", "QUERY"], "datatable", "datatable")->name("ajax.table");

                    // Page routes
                    Route::name("page.")->group(function () use ($param, $options, $controller): void {
                        Route::get("create", "createPage")->name("create");
                        Route::prefix($param)->group(function () use ($options, $controller): void {
                            Route::get("/", "singlePage")->name("single");
                            if (method_exists($controller, "activitiesPage")) {
                                Route::get("activities", "activitiesPage")->name("activities");
                            }
                            Route::get("update", "updatePage")->name("update");
                            if (($options["delete"] ?? false) && method_exists($controller, "delete")) {
                                Route::delete("delete", "delete")->name("delete");
                            }
                        });
                        if (isset($options["page"]) && is_callable($options["page"])) {
                            $options["page"]($param);
                        }
                    });

                    // Ajax routes
                    Route::name("ajax.")->group(function () use ($param, $options, $controller): void {
                        if (method_exists($controller, "editor")) {
                            Route::match(["PUT", "DELETE"], "datatable/editor", "editor")->name("table.editor");
                        }
                        Route::post("create", "create")->name("create");
                        if (class_exists(ActivityController::class)) {
                            Route::get("activities", [ActivityController::class, "group"])->name("activities");
                        }

                        if ($options["upload"] ?? false) {
                            Route::post("upload", "upload")->name("upload");
                        }

                        Route::prefix($param)->group(function () use ($controller): void {
                            Route::put("update", "update")->name("update");
                            if (method_exists($controller, "delete")) {
                                Route::delete("delete", "delete")->name("delete");
                            }
                            if (method_exists($controller, "restore")) {
                                Route::patch("restore", "restore")->name("restore");
                            }
                            if (method_exists($controller, "destroy")) {
                                Route::delete("destroy", "destroy")->name("destroy");
                            }
                        });

                        if (isset($options["selects"])) {
                            foreach ($options["selects"] as $selectName => $method) {
                                Route::get($selectName, $method)->name("select.{$selectName}");
                            }
                        }

                        if (isset($options["ajax"]) && is_callable($options["ajax"])) {
                            $options["ajax"]($param);
                        }
                    });
                });
            });
    }
}
