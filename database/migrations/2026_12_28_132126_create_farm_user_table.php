<?php

use App\Models\Farm;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("farm_user", function (Blueprint $table) {
            $table->foreignIdFor(Farm::class)->constrained()->cascadeOnDelete();
            $table->foreignIdFor(User::class)->constrained()->cascadeOnDelete();
            $table->primary(["farm_id", "user_id"]);
            $table->index("user_id");
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("farm_user");
    }
};
