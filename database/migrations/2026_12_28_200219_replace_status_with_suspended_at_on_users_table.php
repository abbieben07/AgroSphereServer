<?php

use App\Enums\AccountStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table("users", function (Blueprint $table): void {
            $table->timestamp("suspended_at")->nullable();
        });

        DB::table("users")->where("status", "!=", AccountStatus::ACTIVE->value)->update(["suspended_at" => now()]);
        Schema::dropColumns("users", ["status"]);
    }

    public function down(): void
    {
        Schema::table("users", function (Blueprint $table): void {
            $table->enum("status", AccountStatus::values())->default(AccountStatus::ACTIVE->value);
        });

        DB::table("users")->whereNotNull("suspended_at")->update(["status" => AccountStatus::SUSPENDED->value]);
        Schema::dropColumns("users", ["suspended_at"]);
    }
};
