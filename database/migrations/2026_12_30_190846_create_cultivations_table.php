<?php

use App\Models\Crop;
use App\Models\Farm;
use App\Models\Plot;
use App\Models\Season;
use App\Models\Variety;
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
        Schema::create("cultivations", function (Blueprint $table) {
            $table->id();

            $table->geometry("boundary", "polygon", 4326)->nullable();
            $table->string("planting_method")->nullable();
            $table->string("irrigation_method")->nullable();

            $table->date("planted_at")->nullable();
            $table->date("expected_harvest_at")->nullable();
            $table->date("harvested_at")->nullable();

            $table->decimal("expected_yield", 20, 8)->nullable();
            $table->decimal("actual_yield", 20, 8)->nullable();
            $table->string("status")->default("planned");
            $table->json("metadata")->nullable();

            $table->foreignIdFor(Farm::class)->constrained()->restrictOnDelete();
            $table->foreignIdFor(Plot::class)->nullable();
            $table->foreignIdFor(Crop::class)->constrained()->restrictOnDelete();
            $table->foreignIdFor(Variety::class)->nullable();
            $table->foreignIdFor(Season::class)->constrained()->restrictOnDelete();

            $table->foreign(["farm_id", "plot_id"])->references(["farm_id", "id"])->on("plots")->restrictOnDelete();
            $table->foreign(["crop_id", "variety_id"])->references(["crop_id", "id"])->on("varieties")->restrictOnDelete();

            $table->index(["farm_id", "season_id"]);
            $table->index("plot_id");
            $table->index("crop_id");
            $table->index("variety_id");
            $table->index("season_id");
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
        Schema::dropIfExists("cultivations");
    }
};
