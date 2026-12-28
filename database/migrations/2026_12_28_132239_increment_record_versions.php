<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const TABLES = ["farms"];

    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE FUNCTION increment_record_version() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                NEW.version := OLD.version + 1;
                RETURN NEW;
            END;
            $$;
            SQL);

        foreach (self::TABLES as $table) {
            DB::statement("CREATE TRIGGER increment_version BEFORE UPDATE ON {$table} FOR EACH ROW EXECUTE FUNCTION increment_record_version()");
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            DB::statement("DROP TRIGGER increment_version ON {$table}");
        }

        DB::statement("DROP FUNCTION increment_record_version()");
    }
};
