<?php

use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table("farms", function (Blueprint $table) {
            $table->foreignIdFor(User::class)->nullable()->index()->constrained()->restrictOnDelete();
            $table->foreignIdFor(Organization::class)->nullable()->index()->constrained()->restrictOnDelete();
        });

        DB::statement("ALTER TABLE farms ADD CONSTRAINT farms_one_owner CHECK (num_nonnulls(user_id, organization_id) = 1)");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE farms DROP CONSTRAINT farms_one_owner");

        Schema::table("farms", function (Blueprint $table) {
            $table->dropConstrainedForeignId("organization_id");
            $table->dropConstrainedForeignId("user_id");
        });
    }
};
