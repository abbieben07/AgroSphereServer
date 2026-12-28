<?php

use App\Enums\AccountStatus;
use App\Enums\User\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table("users", function (Blueprint $table) {
            $table->string("email")->nullable()->change();
            $table->string("phone_e164")->nullable()->unique();
            $table->softDeletes();
            $table->timestamp("phone_verified_at")->nullable();
            $table->enum("role", Role::values())->default(Role::FARMER->value);
            $table->enum("status", AccountStatus::values())->default(AccountStatus::ACTIVE->value);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table("users", function (Blueprint $table) {
            $table->string("email")->nullable(false)->change();
            $table->dropColumn(["phone_e164", "phone_verified_at", "role", "status", "deleted_at"]);
        });
    }
};
