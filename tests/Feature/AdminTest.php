<?php

use App\Enums\Admin\Role;
use App\Models\Admin;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function (): void {
    $this->withoutVite();
    $this->admin = Admin::factory()->create(["email" => "admin@example.test"]);
});

it("keeps farmer registration and profile routes off the admin dashboard", function (): void {
    $this->get("/")->assertRedirectToRoute("login");
    $this->get("/register")->assertNotFound();
    $this->get("/profile")->assertNotFound();
    $this->postJson("/register")->assertNotFound();
    $this->get("/api/profile")->assertUnauthorized();
});

it("authenticates admins separately from farmers and ends suspended sessions", function (): void {
    $farmer = User::factory()->create();
    $this->postJson("/login", ["email" => $farmer->email, "password" => "password"])->assertUnprocessable();
    $this->postJson("/api/login", ["identifier" => $this->admin->email, "password" => "password"])->assertUnprocessable();
    $this->post("/login", ["email" => $this->admin->email, "password" => "password"])->assertRedirectToRoute("dashboard.page");
    $this->assertAuthenticatedAs($this->admin, "admin");
    $this->get("/")->assertInertia(fn (AssertableInertia $page) => $page->component("admin/Dashboard")
        ->where("auth.user.id", $this->admin->id)->where("auth.user.role", "manager")->missing("auth.user.password")->has("counters.farmers")->has("counters.organizations")->has("counters.farms"));
    $this->getJson("/api/profile")->assertUnauthorized();
    $this->admin->forceFill(["suspended_at" => now()])->save();
    $this->actingAs($this->admin, "admin")->get("/")->assertRedirectToRoute("login");
    $this->assertGuest("admin");
    $this->postJson("/login", ["email" => $this->admin->email, "password" => "password"])->assertUnprocessable();
});

it("separates password reset tokens for the same email and supports admin logout", function (): void {
    Notification::fake();
    $user = User::factory()->create(["email" => $this->admin->email]);
    $this->postJson("/password/recover", ["email" => $this->admin->email])->assertOk();
    $notification = Notification::sent($this->admin, ResetPassword::class)->sole();
    $this->get($notification->toMail($this->admin)->actionUrl)->assertInertia(fn (AssertableInertia $page) => $page->component("auth/ResetPassword"));
    expect(Password::broker("users")->tokenExists($user, $notification->token))->toBeFalse();
    $this->post("/password/reset", ["email" => $this->admin->email, "token" => $notification->token, "password" => "New-password-123", "password_confirmation" => "New-password-123"])->assertRedirectToRoute("login");
    $this->post("/login", ["email" => $this->admin->email, "password" => "New-password-123"])->assertRedirectToRoute("dashboard.page");
    $this->post("/logout")->assertRedirect();
    $this->assertGuest("admin");
});

it("seeds a working administrator without resetting a changed password", function (): void {
    $email = "abbieben07@gmail.com";
    Admin::query()->where("email", $email)->update(["email" => "existing-admin@example.test"]);
    $this->seed(DatabaseSeeder::class);
    $admin = Admin::query()->where("email", $email)->sole();
    expect($admin->role)->toBe(Role::ADMIN);
    $this->post("/login", ["email" => $email, "password" => "password"])->assertRedirectToRoute("dashboard.page");
    $this->assertAuthenticatedAs($admin, "admin");

    $admin->password = "changed-password";
    $admin->save();
    $this->seed(DatabaseSeeder::class);
    expect(Admin::query()->where("email", $email)->sole()->password)->toBe($admin->password);
});
