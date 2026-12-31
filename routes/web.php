<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::controller(AuthController::class)->middleware(["guest:admin"])->group(function () {
    Route::get("login", "loginPage")->name("login");

    Route::name("auth.")->prefix("password")->group(function () {
        Route::name("page.password.")->group(function () {
            Route::get("recover", "recoverPasswordPage")->name("recover");
            Route::get("reset", "resetPasswordPage")->name("reset");
        });

        Route::name("ajax.password.")->group(function () {
            Route::post("recover", "recoverPassword")->name("recover")->middleware("throttle:5,1");
            Route::post("reset", "resetPassword")->name("reset")->middleware("throttle:10,1");
        });
    });
});

Route::middleware(["auth:admin", "auth.session"])->group(function () {
    Route::controller(DashboardController::class)->group(function () {
        Route::get("/", "dashboardPage")->name("dashboard.page");
    });
});
