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
        Schema::create("seasons", function (Blueprint $table) {
            $table->id();

            $table->string("name");
            $table->smallInteger("year");
            $table->string("type");
            $table->date("starts_at");
            $table->date("ends_at");
            $table->text("description")->nullable();
            $table->json("metadata")->nullable();

            $table->index(["year", "type"]);

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists("seasons");
    }
};
