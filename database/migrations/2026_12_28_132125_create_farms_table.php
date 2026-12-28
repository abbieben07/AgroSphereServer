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
        Schema::create("farms", function (Blueprint $table) {
            $table->ulid("id")->primary();
            $table->string("name");
            $table->string("type_code");
            $table->string("state_code", 20);
            $table->foreign("state_code")->references("code")->on("states");
            $table->string("area_code", 20);
            $table->foreign("area_code")->references("code")->on("areas");
            $table->decimal("declared_area_ha", 20, 8)->nullable();
            $table->decimal("entered_area", 20, 8)->nullable();
            $table->string("entered_unit", 20)->nullable();
            $table->foreign("entered_unit")->references("code")->on("units");
            $table->decimal("lat", 10, 7)->nullable();
            $table->decimal("lon", 10, 7)->nullable();
            $table->decimal("accuracy_m", 20, 8)->nullable();
            $table->enum("status", ["active", "archived"])->default("active");
            $table->bigInteger("version")->default(1);
            $table->timestampsTz();
            $table->index(["state_code", "area_code"]);
            $table->index(["area_code"]);
            $table->index(["entered_unit"]);
            $table->foreign(["state_code", "area_code"])->references(["state_code", "code"])->on("areas");
        });

        DB::statement("ALTER TABLE farms ADD CHECK (declared_area_ha > 0)");
        DB::statement("ALTER TABLE farms ADD CHECK (entered_area > 0)");
        DB::statement("ALTER TABLE farms ADD CHECK (lat BETWEEN -90 AND 90)");
        DB::statement("ALTER TABLE farms ADD CHECK (lon BETWEEN -180 AND 180)");
        DB::statement("ALTER TABLE farms ADD CHECK (accuracy_m >= 0)");
        DB::statement("ALTER TABLE farms ADD CHECK (version > 0)");
        DB::statement("ALTER TABLE farms ADD CHECK ((lat IS NULL) = (lon IS NULL))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists("farms");
    }
};
