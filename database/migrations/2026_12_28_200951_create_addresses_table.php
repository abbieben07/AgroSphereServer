<?php

use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("addresses", function (Blueprint $table): void {
            $table->ulid("id")->primary();
            $table->string("addressable_type");
            $table->string("addressable_id", 26);
            $table->unique(["addressable_type", "addressable_id"]);
            $table->text("street");
            $table->string("city")->nullable();
            $table->foreignUlid("area_id")->nullable()->constrained();
            $table->foreignUlid("state_id")->nullable()->constrained();
            $table->timestampsTz();
        });

        foreach (["users" => User::class, "organizations" => Organization::class] as $table => $owner) {
            foreach (DB::table($table)->select("id", "address")->whereNotNull("address")->lazyById() as $row) {
                DB::table("addresses")->insert([
                    "id"               => (string) Str::ulid(),
                    "addressable_type" => $owner,
                    "addressable_id"   => (string) $row->id,
                    "street"           => $table === "users" ? Crypt::decryptString($row->address) : $row->address,
                    "created_at"       => now(),
                    "updated_at"       => now(),
                ]);
            }
            Schema::dropColumns($table, ["address"]);
        }
    }

    public function down(): void
    {
        foreach (["users", "organizations"] as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->text("address")->nullable();
            });
        }

        $addresses = DB::table("addresses")
            ->whereIn("addresses.addressable_type", [User::class, Organization::class])
            ->leftJoin("areas", "areas.id", "=", "addresses.area_id")
            ->leftJoin("states", "states.id", "=", "addresses.state_id")
            ->select("addresses.*", "areas.label as area", "states.label as state");

        foreach ($addresses->lazyById(500, "addresses.id", "id") as $row) {
            $address = implode(", ", array_filter([$row->street, $row->city, $row->area, $row->state], fn (?string $part): bool => $part !== null));
            if ($row->addressable_type === User::class) {
                DB::table("users")->where("id", $row->addressable_id)->update(["address" => Crypt::encryptString($address)]);
            } else {
                DB::table("organizations")->where("id", $row->addressable_id)->update(["address" => $address]);
            }
        }

        DB::table("organizations")->whereNull("address")->update(["address" => ""]);
        Schema::table("organizations", function (Blueprint $table): void {
            $table->text("address")->nullable(false)->change();
        });

        Schema::dropIfExists("addresses");
    }
};
