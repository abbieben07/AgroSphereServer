<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::redirect("/", "/login");

Route::middleware("guest")->controller(AuthController::class)->group(function () {
    Route::get("register", "registerPage")->name("register");
    Route::post("register/code", "sendRegistrationCode")->middleware("throttle:5,1,register-send")->name("auth.ajax.register.code");
    Route::post("register/verify", "verifyRegistrationCode")->middleware("throttle:10,1,register-verify")->name("auth.ajax.register.verify");
    Route::post("register", "register")->middleware("throttle:10,1")->name("auth.ajax.register");
    Route::get("login", "loginPage")->name("login");

    Route::prefix("password")->group(function () {
        Route::get("recover", "recoverPasswordPage")->name("auth.page.password.recover");
        Route::get("reset", "resetPasswordPage")->name("auth.page.password.reset");
        Route::post("recover", "recoverPassword")->middleware("throttle:5,1")->name("auth.ajax.password.recover");
        Route::post("reset", "resetPassword")->middleware("throttle:10,1")->name("auth.ajax.password.reset");
    });
});

Route::middleware(["auth", "auth.session"])->prefix("profile")->name("profile.")->controller(ProfileController::class)->group(function () {
    Route::get("/", "profilePage")->name("page.single");
    Route::get("update", "profileUpdatePage")->name("page.update");
    Route::post("convert", "convert")->middleware("throttle:5,1")->name("ajax.convert");
    Route::patch("update", "profileUpdate")->middleware("throttle:20,1")->name("ajax.update");
});
