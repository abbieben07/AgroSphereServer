<?php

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
        Schema::create("states", function (Blueprint $table) {
            $table->ulid("id")->primary();
            $table->string("code", 20);
            $table->string("label");
            $table->boolean("enabled")->default(true);
            $table->timestampsTz();
            $table->unique(["code"]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists("states");
    }
};
