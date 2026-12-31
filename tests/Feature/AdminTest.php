<?php

use App\Enums\Admin\Role;
use App\Models\Admin;
use App\Models\Area;
use App\Models\Farm;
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

it("requires an admin session to browse :dataset", function (string $model): void {
    $url = route("{$model}.page.group");
    $this->get($url)->assertRedirectToRoute("login");

    $this->actingAs($this->admin, "admin")->get($url)
        ->assertInertia(fn (AssertableInertia $page) => $page->component("{$model}/Group"));
    $this->getJson(route("{$model}.ajax.table", ["draw" => 2, "length" => 1]))
        ->assertOk()->assertJsonPath("draw", 2)->assertJsonStructure(["recordsTotal", "recordsFiltered", "data"]);
})->with(["farm", "plot", "crop", "user", "organization"]);

it("denies guests and managers access to admin accounts", function (): void {
    $this->get("/admins")->assertRedirectToRoute("login");
    $this->actingAs($this->admin, "admin")->get("/admins")->assertForbidden();
    $this->getJson("/admin/datatable")->assertForbidden();
    $this->get("/admin/create")->assertForbidden();
    $this->get("/admin/{$this->admin->id}")->assertForbidden();
    $this->get("/admin/{$this->admin->id}/update")->assertForbidden();
    $this->postJson("/admin/create")->assertForbidden();
    $this->putJson("/admin/{$this->admin->id}/update")->assertForbidden();
});

it("allows administrators to search admin accounts without exposing credentials", function (): void {
    $admin = Admin::factory()->create(["role" => Role::ADMIN]);
    $this->actingAs($admin, "admin")->getJson(route("admin.ajax.table", ["search" => ["value" => $this->admin->email]]))
        ->assertOk()->assertJsonCount(1, "data")->assertJsonPath("data.0.id", $this->admin->id)
        ->assertJsonPath("data.0.role_label", "Manager")
        ->assertJsonMissingPath("data.0.password")->assertJsonMissingPath("data.0.remember_token");
});

it("opens the four :dataset pages and saves changes", function (string $model, string $field): void {
    $this->actingAs(Admin::factory()->create(["role" => Role::ADMIN]), "admin");
    $this->get(route("{$model}.page.group"))->assertInertia(fn (AssertableInertia $page) => $page->component("{$model}/Group"));
    $this->get(route("{$model}.page.create"))->assertInertia(fn (AssertableInertia $page) => $page->component("{$model}/Create"));
    $this->postJson(route("{$model}.ajax.create"))->assertUnprocessable()->assertJsonValidationErrors($field);

    $data = match ($model) {
        "admin", "user" => [
            "firstname" => "Alex", "lastname" => "Lee", "email" => "alex-{$model}@example.test",
            "password"  => "Example-password-123!", "password_confirmation" => "Example-password-123!",
            ...($model === "admin" ? ["role" => "manager"] : ["phone" => "+2348012345678"]),
        ],
        "organization" => [
            "title"   => "Green Farm", "cac" => "RC-1234567", "phone" => "+2348012345678", "email" => "green@example.test",
            "area_id" => Area::factory()->create()->id, "street" => "Farm Road", "city" => "Abuja",
        ],
        "farm" => [
            "title"    => "Hill Farm", "owner_id" => User::factory()->create()->id, "owner_type" => "user",
            "area_id"  => Area::factory()->create()->id,
            "location" => '{"type":"Polygon","coordinates":[[[3,7],[3,8],[4,8],[3,7]]]}',
        ],
        "plot" => ["title" => "North", "farm_id" => Farm::factory()->create()->id, "soil" => "loam"],
        "crop" => ["name" => "Maize", "code" => "TEST-MZ"],
    };
    $record = $this->postJson(route("{$model}.ajax.create"), $data)->assertCreated()->json($model);
    $this->get($record["single"])->assertInertia(fn (AssertableInertia $page) => $page
        ->component("{$model}/Single")->where("{$model}.id", $record["id"])->missing("{$model}.password"));
    $this->get($record["update"])->assertInertia(fn (AssertableInertia $page) => $page->component("{$model}/Update"));

    unset($data["password"], $data["password_confirmation"]);
    $data[$field] = "Updated " . $data[$field];
    $updated      = $this->putJson($record["update"], $data)->assertOk()->json($model);
    $this->get($updated["single"])->assertInertia(fn (AssertableInertia $page) => $page
        ->component("{$model}/Single")->where("{$model}.{$field}", $data[$field]));
})->with([
    ["admin", "firstname"], ["user", "firstname"], ["organization", "title"],
    ["farm", "title"], ["plot", "title"], ["crop", "name"],
]);
