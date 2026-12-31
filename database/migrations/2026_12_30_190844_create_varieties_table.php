<?php

use App\Models\Crop;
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
        Schema::create("varieties", function (Blueprint $table) {
            $table->id();

            $table->string("slug");
            $table->string("title");
            $table->string("code");
            $table->integer("maturity_days")->nullable();
            $table->decimal("yield_potential", 20, 8)->nullable();
            $table->string("drought_tolerance")->nullable();
            $table->json("disease_resistance")->nullable();
            $table->json("pest_resistance")->nullable();
            $table->text("description")->nullable();
            $table->json("metadata")->nullable();
            $table->foreignIdFor(Crop::class)->constrained()->restrictOnDelete();

            $table->unique(["crop_id", "code"]);
            $table->unique(["crop_id", "id"]);

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists("varieties");
    }
};
