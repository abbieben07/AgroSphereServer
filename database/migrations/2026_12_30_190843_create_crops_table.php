<?php

use App\Enums\Crop\Category;
use App\Enums\Crop\Lifecycle;
use App\Enums\Crop\Pathway;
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
        Schema::create("crops", function (Blueprint $table) {
            $table->id();
            $table->string("slug");
            $table->string("title");
            $table->string("code")->unique();

            $table->string("family")->nullable();
            $table->string("genus")->nullable();
            $table->string("species")->nullable();

            $table->enum("category", Category::values())->nullable();
            $table->enum("lifecycle", Lifecycle::values())->nullable();
            $table->enum("photosynthetic_pathway", Pathway::values())->nullable();

            $table->integer("germination_days")->nullable();
            $table->integer("maturity_days")->nullable();
            $table->json("temperature")->nullable();
            $table->json("rainfall")->nullable();
            $table->json("soil_ph")->nullable();
            $table->json("soil_types")->nullable();
            $table->decimal("root_depth", 12, 4)->nullable();
            $table->json("growth_stages")->nullable();

            $table->text("description")->nullable();
            $table->json("metadata")->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists("crops");
    }
};
