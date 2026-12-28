<?php

namespace App\Custom\Vendors;

use App\Custom\Vendor;
use App\Enums\Employment\Company;
use App\Enums\User\Gender;
use App\Enums\User\GID;
use App\Exceptions\PremblyException;
use App\Models\Account;
use App\Models\User;
use Closure;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class Prembly extends Vendor
{
    public static string $url = "https://api.prembly.com/identitypass/verification";

    public static function setup(?Closure $middleware = null) : Http|PendingRequest
    {
        $request = Http::baseUrl(static::$url)
            ->withHeaders([
                "app_id"    => config("prembly.app_key"),
                "x-api-key" => config("prembly.private_key"),
            ])
            ->asJson()
            ->acceptJson();

        if ($middleware) {
            $request = $request->withMiddleware($middleware);
        }

        return $request;
    }

    public static function banks() : Collection
    {
        //$base_url = self::$url;
        $response = self::cache("prembly_banks", fn () => self::get("/bank_account/bank_code"));
        abort_unless($response->json("status"), 403, "Failed to fetch Banks Codes");
        //report_unless(self::validate($response), "Failed to fetch Banks Codes");

        return collect($response[ "data" ])->map(fn ($item) => [ "name" => $item[ "name" ], "code" => $item[ "code" ] ]);
    }

    public static function bank(string $code) : ?array
    {
        return self::banks()->where(fn ($item) => $item[ "code" ] == $code)->first();
    }

    public static function account(Account $account) : ?array
    {
        $payload = [
            "bank_code" => $account->code,
            "number"    => $account->number,
        ];

        $response = self::post("/bank_account/basic", $payload);

        abort_unless($response->json("status"), 403, "Failed to get Bank Account Details");

        return [
            "name" => data_get($response, "account_data.account_name"),
        ];
    }

    public static function parseBVN($bvn) : array
    {
        $dob = app()->environment([ "production", "staging" ]) ? "d-M-Y" : "Y-m-d";

        $data = json_decode(static::getBVN($bvn)->data, true);

        return [
            "firstname"  => data_get($data, "firstName", ""),
            "middlename" => data_get($data, "middleName", ""),
            "lastname"   => data_get($data, "lastName", ""),
            "birthday"   => Carbon::createFromFormat($dob, data_get($data, "dateOfBirth", "")),
            "gender"     => Gender::symbol(data_get($data, "gender", "")),
            "phone1"     => data_get($data, "phoneNumber1", ""),
            "phone2"     => data_get($data, "phoneNumber2", ""),
            "email"      => data_get($data, "email", ""),
            "watched"    => data_get($data, "watchListed", "NO") === "YES"
        ];
    }

    public static function getBVN(string $bvn) : object
    {
        return DB::table("bvns")->where("number", $bvn)->firstOrCreate(function () use ($bvn) {

            $payload = [
                "number" => $bvn,
            ];

            $response = self::post("/bvn", $payload);

            $response->throwIf(fn (Response $response) => !$response->json("status"));

            // abort_unless($response->json("status"), 403, "We are unable to verify your account due to a downtime from our partners. Please try again later");
            abort_if($response->json("data.watchListed") === "YES", 403, "We are unable to verify");

            return [
                "number" => $bvn,
                "data"   => json_encode($response->json("data"))
            ];
        });
    }

    public static function parseVIN(string $vin, string $firstname, string $lastname, Carbon $birthday_at, string $lga, string $state)
    {
        $data = json_decode(self::getVIN($vin, $firstname, $lastname, $birthday_at, $lga, $state)->data, true);

        return [
            "firstname" => data_get($data, "first_name", ""),
            "lastname"  => data_get($data, "last_name", ""),
            "birthday"  => Carbon::createFromFormat("Y-m-d", data_get($data, "date_of_birth", "")),
            //"gender"      => Gender::symbol(data_get($data, "gender", "")),
        ];
    }

    public static function getVIN(string $vin, string $firstname, string $lastname, Carbon $birthday_at, string $lga, string $state) : object
    {
        return DB::table("gids")->where("number", $vin)->where("type", GID::VIN)->firstOrCreate(function () use ($vin, $firstname, $lastname, $birthday_at, $lga, $state) {
            $payload = [
                "number"     => $vin,
                "first_name" => Str::lower($firstname),
                "last_name"  => Str::lower($lastname),
                "dob"        => $birthday_at->format("Y-m-d"),
                "lga"        => Str::lower($lga),
                "state"      => Str::lower($state),
            ];

            $response = self::post("/voters_card", $payload);

            $response->throwIf(fn (Response $response) => !$response->json("status"));

            abort_unless($response->json("status"), 403, "We are unable to verify your account due to a downtime from our partners. Please try again later");

            return [
                "number" => $vin,
                "type"   => GID::VIN->value,
                "data"   => json_encode($response->json("vc_data") ?? $response->json("data"))
            ];
        });
    }

    public static function parseDLN(string $dln, string $firstname, string $lastname, Carbon $birthday_at) : array
    {
        $data = json_encode(self::getDLN($dln, $firstname, $lastname, $birthday_at)->data, true);

        return [
            "firstname" => data_get($data, "firstName", ""),
            "lastname"  => data_get($data, "lastName", ""),
            "birthday"  => Carbon::createFromFormat("Y-m-d", data_get($data, "birthDate", "")),
            "gender"    => Gender::symbol(data_get($data, "gender", "")),
        ];
    }

    public static function getDLN(string $dln, string $firstname, string $lastname, Carbon $birthday_at) : object
    {
        return DB::table("gids")->where("number", $dln)->where("type", GID::DLN)->firstOrCreate(function () use ($dln, $firstname, $lastname, $birthday_at) {
            $payload = [
                "number"     => $dln,
                "first_name" => $firstname,
                "last_name"  => $lastname,
                "dob"        => $birthday_at->format("Y-m-d"),

            ];

            $response = self::post("/drivers_license/advance", $payload);

            $response->throwIf(fn (Response $response) => !$response->json("status"));

            //abort_unless($response->json("status"), 403, "We are unable to verify your account due to a downtime from our partners. Please try again later");

            return [
                "number" => $dln,
                "type"   => GID::DLN->value,
                "data"   => json_encode($response->json("frsc_data") ?? $response->json("data"))
            ];
        });

    }

    public static function parseIPN(string $ipn, string $lastname) : array
    {
        $data = json_encode(self::getIPN($ipn, $lastname)->data,true);

        return [
            "firstname" => data_get($data, "first_name", ""),
            "lastname"  => data_get($data, "last_name", ""),
            "birthday"  => Carbon::createFromFormat("d/m/Y", data_get($data, "dob", "")),
            "gender"    => Gender::symbol(data_get($data, "gender", "")),
            "phone"     => data_get($data, "mobile", "")
        ];
    }

    public static function getIPN(string $ipn, string $lastname) : object
    {
        return DB::table("gids")->where("number", $ipn)->where("type", GID::IPN)->firstOrCreate(function () use ($ipn, $lastname) {
            $payload = [
                "number"    => $ipn,
                "last_name" => Str::lower($lastname),
            ];

            $response = self::post("/national_passport", $payload);

            $response->throwIf(fn (Response $response) => !$response->json("status"));

            //abort_unless($response->json("status"), 403, "We are unable to verify your account due to a downtime from our partners. Please try again later");

            return [
                "number" => $ipn,
                "type"   => GID::IPN->value,
                "data"   => json_encode($response->json("data")),
            ];
        });
    }

    public static function parseNIN(string $nin, Carbon $birthday_at) : array
    {
        $data = json_decode(self::getNIN($nin, $birthday_at)->data, true);

        return [
            "firstname"  => data_get($data, "firstname", ""),
            "middlename" => data_get($data, "middlename", ""),
            "lastname"   => data_get($data, "surname", ""),
            "birthday"   => Carbon::parse(data_get($data, "birthdate", "")),
            "gender"     => Gender::symbol(data_get($data, "gender", "")),
            "phone"      => data_get($data, "telephoneno", ""),
            "email"      => data_get($data, "email", "")
        ];
    }

    public static function getNIN(string $nin, Carbon $birthday_at) : object
    {
        return DB::table("gids")->where("number", $nin)->where("type", GID::NIN)->firstOrCreate(function () use ($nin, $birthday_at) {
            $payload = [
                "number_nin"    => $nin,
                "date_of_birth" => $birthday_at->format("Y-m-d")
            ];

            $response = self::post("/vnin", $payload);

            $response->throwIf(fn (Response $response) => !$response->json("status"));

            //abort_unless($response->json("status"), 403, "We are unable to verify your account due to a downtime from our partners. Please try again later");

            $data = $response->json("nin_data") ?? $response->json("data");

            //$address   = data_get($data, "residence_address", "");
            //$suspended = "NIN SUSPENDED,KINDLY VISIT A NIMC CENTER FOR MODIFICATION";
            //abort_if(Str::similar($address, $suspended), 403, "Your NIN has been suspended. Kindly visit a NIMC center for modification");

            return [
                "number" => $nin,
                "type"   => GID::NIN->value,
                "data"   => json_encode($data),
            ];
        });
    }

    public static function CAC(User $user, string $name, string $cac, Company $company)
    {
        $payload = [
            "rc_number"    => $cac,
            "company_type" => $company->value,
            "company_name" => $name,
        ];

        $response = self::post("/cac/advance", $payload);
        abort_unless($response->json("status"), 403, "Failed to verify Corporate Affairs Commission Number");

        $data      = $response[ "data" ];
        $directors = collect($data[ "directors" ]);
        $director  = $directors->filter(fn ($director) => Str::similar($user->firstname, $director[ "firstname" ]) && Str::similar($user->lastname, $director[ "surname" ]))->first();

        abort_unless($director, 402, "Failed to find You as a registered director");

        $result = 0;
        $result += Str::similar($user->firstname, $director[ "firstname" ]) ? 1 : 0;
        $result += Str::similar($user->lastname, $director[ "surname" ]) ? 1 : 0;
        $result += $user->gender === Gender::symbol($director[ "gender" ]) ? 4 : 0;
        if (!empty($director[ "dateOfBirth" ])) {
            $result += $user->birthday_at->isSameDay(Carbon::createFromFormat("d-m-Y", $director[ "dateOfBirth" ])) ? 2 : 0;
        } else {
            $result += 1;
        }
        $result += $user->phone->equals($director[ "phoneNumber" ]) ? 1 : 0;
        $result += $user->email === $director[ "email" ] ? 1 : 0;

        return $result >= 6;
    }

    private static function cache(string $uri, Closure $callback) : Response
    {
        if (Cache::has($uri)) {
            return Cache::get($uri);
        } else {
            $response = $callback();
            Cache::put($uri, $response);
            return $response;
        }
    }

    private static function error(Response $response) : void
    {
        throw_unless($response->json("status"), PremblyException::class, $response);
    }
}
