<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create("areas", function (Blueprint $table) {
            $table->ulid("id")->primary();
            $table->string("code", 20);
            $table->string("state_code", 20);
            $table->foreign("state_code")->references("code")->on("states");
            $table->string("label");
            $table->decimal("estimate_lat", 10, 7)->nullable();
            $table->decimal("estimate_lon", 10, 7)->nullable();
            $table->boolean("enabled")->default(true);
            $table->timestampsTz();
            $table->unique(["code"]);
            $table->unique(["state_code", "code"]);
        });

        DB::statement("ALTER TABLE areas ADD CHECK (estimate_lat BETWEEN -90 AND 90)");
        DB::statement("ALTER TABLE areas ADD CHECK (estimate_lon BETWEEN -180 AND 180)");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists("areas");
    }
};
