<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CropController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FarmController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\PlotController;
use App\Http\Controllers\UserController;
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

    Route::routes("farm", FarmController::class, ["binding" => "slug"]);
    Route::routes("plot", PlotController::class, ["binding" => "id"]);
    Route::routes("crop", CropController::class, ["binding" => "id"]);
    Route::routes("user", UserController::class, ["binding" => "id"]);
    Route::routes("organization", OrganizationController::class, ["binding" => "id"]);

    Route::middleware("can:manageAdmins")->group(function (): void {
        Route::routes("admin", AdminController::class, ["binding" => "id"]);
    });
});
