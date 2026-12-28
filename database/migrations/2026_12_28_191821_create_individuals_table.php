<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("individuals", function (Blueprint $table) {
            $table->foreignIdFor(User::class)->primary()->constrained()->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create("organization_registrations", function (Blueprint $table) {
            $table->foreignIdFor(User::class)->primary()->constrained()->cascadeOnDelete();
            $table->timestampTz("registered_at")->useCurrent();
        });

        DB::unprepared(<<<'SQL'
            CREATE FUNCTION guard_individual() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                PERFORM id FROM users WHERE id = NEW.user_id FOR UPDATE;
                IF EXISTS (SELECT 1 FROM organization_registrations WHERE user_id = NEW.user_id)
                    OR EXISTS (SELECT 1 FROM organization_user WHERE user_id = NEW.user_id) THEN
                    RAISE EXCEPTION 'An organisation account cannot become an individual' USING ERRCODE = '23514';
                END IF;
                RETURN NEW;
            END $$;

            CREATE TRIGGER guard_individual BEFORE INSERT OR UPDATE OF user_id ON individuals
                FOR EACH ROW EXECUTE FUNCTION guard_individual();
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists("individuals");
        DB::statement("DROP FUNCTION guard_individual()");
        Schema::dropIfExists("organization_registrations");
    }
};
