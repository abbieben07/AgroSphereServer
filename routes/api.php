<?php

use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\FarmController;
use App\Http\Controllers\API\OrganizationController;
use App\Http\Controllers\API\PlotController;
use App\Http\Controllers\API\ProfileController;
use App\Http\Controllers\API\StateController;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\AuthenticateSession;

Route::name("api.")->group(function () {
    Route::controller(AuthController::class)->group(function () {
        Route::post("register", "register")->name("register");
        Route::post("login", "login")->name("login");

        Route::name("password.")->prefix("password")->group(function () {
            Route::post("recover", "recoverPassword")->name("recover")->middleware("throttle:5,1,farmer-recover");
            Route::post("reset", "resetPassword")->name("reset")->middleware("throttle:10,1,farmer-reset");
        });

        Route::middleware("auth:sanctum")->group(function () {
            Route::get("user", "user")->name("user");

            Route::post("verify/email/send", "sendVerifyEmail")->name("verify.email.send");
            Route::post("verify/email", "verifyEmail")->name("verify.email");

            Route::post("verify/phone/send", "sendVerifyPhone")->name("verify.phone.send");
            Route::post("verify/phone", "verifyPhone")->name("verify.phone");

            Route::post("logout", "logout")->name("logout");
        });
    });

    Route::middleware(["auth:sanctum", AuthenticateSession::class])->group(function () {

        Route::controller(StateController::class)->group(function () {
            Route::get("states", "group")->name("state.group");
            Route::get("states/{state}/areas", "areas")->name("state.areas");
        });

        Route::prefix("farm/{farm}/plot")->name("farm.plot.")->scopeBindings()->controller(PlotController::class)->group(function () {
            Route::query("table", "table")->name("table");
            Route::post("create", "create")->name("create");
            Route::get("{plot}", "single")->name("single");
            Route::patch("{plot}/update", "update")->name("update");
        });

        Route::name("farm.")->controller(FarmController::class)->group(function () {
            Route::get("farms", "group")->name("group");
            Route::prefix("farm")->group(function () {
                Route::query("table", "table")->name("table");
                Route::post("create", "create")->name("create");
                Route::prefix("{farm}")->group(function () {
                    Route::get("/", "single")->name("single");
                    Route::patch("update", "update")->name("update");
                    Route::delete("delete", "delete")->name("delete");
                });
            });
        });

        Route::prefix("organization")->name("organization.")->controller(OrganizationController::class)->group(function () {
            Route::post("create", "create")->name("create")->middleware("throttle:10,1,organization-create");
        });

        Route::prefix("profile")->name("profile.")->controller(ProfileController::class)->group(function () {
            Route::get("/", "single")->name("single");
            Route::post("setup", "setup")->name("setup")->middleware("throttle:10,1,setup");
            Route::patch("update", "update")->name("update");
            Route::post("convert", "convert")->name("convert")->middleware("throttle:5,1,convert");
        });
    });
});
