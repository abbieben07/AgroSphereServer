<?php

use App\Enums\Plot\Soil;
use App\Models\Farm;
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
        Schema::create("plots", function (Blueprint $table) {
            $table->id();

            $table->foreignIdFor(Farm::class)->constrained()->restrictOnDelete();

            $table->string("title");
            $table->geometry("boundary", "polygon", 4326)->nullable();
            $table->enum("soil", Soil::values());
            $table->json("metadata")->nullable();

            $table->unique(["farm_id", "id"]);
            $table->spatialIndex("boundary");

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists("plots");
    }
};
