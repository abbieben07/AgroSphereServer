<?php

use App\Enums\User\GidType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table("users", function (Blueprint $table) {
            $table->renameColumn("name", "firstname");
            $table->renameColumn("phone_e164", "phone");
            $table->string("lastname")->nullable();
            $table->enum("gid_type", GidType::values())->nullable();
            $table->text("gid")->nullable();
            $table->text("address")->nullable();
        });
    }

    public function down(): void
    {
        Schema::table("users", function (Blueprint $table) {
            $table->renameColumn("firstname", "name");
            $table->renameColumn("phone", "phone_e164");
            $table->dropColumn(["lastname", "gid_type", "gid", "address"]);
        });
    }
};
