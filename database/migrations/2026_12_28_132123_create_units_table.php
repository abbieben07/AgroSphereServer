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
        Schema::create("units", function (Blueprint $table) {
            $table->ulid("id")->primary();
            $table->string("code", 20);
            $table->string("label");
            $table->string("dimension");
            $table->decimal("factor_to_base", 20, 8)->nullable();
            $table->boolean("enabled")->default(true);
            $table->timestampsTz();
            $table->unique(["code"]);
        });

        DB::statement("ALTER TABLE units ADD CHECK (factor_to_base > 0)");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists("units");
    }
};
