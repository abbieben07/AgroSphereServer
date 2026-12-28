<?php

namespace App\Custom;

use App\Models\RNPL;
use App\Models\User;
use App\Models\Vault;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;


class Zoho
{
    private const REFRESH_TOKEN = "zoho_refresh_token";

    private const ACCESS_TOKEN = "zoho_access_token";

    public static function init()
    {
        if (!Cache::get(self::REFRESH_TOKEN)) {
            $client_id     = config("zoho.client_id");
            $client_secret = config("zoho.client_secret");
            $token         = config("zoho.token");

            $response = Http::asForm()->post("https://accounts.zoho.com/oauth/v2/token", [
                "client_id"     => $client_id,
                "client_secret" => $client_secret,
                "grant_type"    => "authorization_code",
                "code"          => $token,
            ]);
            $data     = $response->json();
            if (isset($data[ "refresh_token" ])) {
                Cache::set(self::REFRESH_TOKEN, $data[ "refresh_token" ], $data[ "expires_in" ]);
            }

            if (isset($data[ "access_token" ])) {
                Cache::set(self::ACCESS_TOKEN, $data[ "access_token" ], $data[ "expires_in" ]);
            }
        }
    }

    private static function refresh() : string
    {
        $client_id     = config("zoho.client_id");
        $client_secret = config("zoho.client_secret");
        $refresh_token = Cache::get(self::REFRESH_TOKEN);

        $response = Http::asForm()->post("https://accounts.zoho.com/oauth/v2/token", [
            "client_id"     => $client_id,
            "client_secret" => $client_secret,
            "grant_type"    => "refresh_type",
            "refresh_token" => $refresh_token,
        ]);
        $data     = $response->json();
        if (isset($data[ "refresh_token" ])) {
            Cache::set(self::REFRESH_TOKEN, $data[ "refresh_token" ], 60 * 60 * 24 * 60);
        }

        return $data[ "refresh_token" ];
    }

    private static function access() : string
    {
        $client_id     = config("zoho.client_id");
        $client_secret = config("zoho.client_secret");
        $refresh_token = Cache::get(self::REFRESH_TOKEN) ?? self::refresh();

        $response = Http::asForm()->post("https://accounts.zoho.com/oauth/v2/token", [
            "client_id"     => $client_id,
            "client_secret" => $client_secret,
            "grant_type"    => "refresh_type",
            "refresh_token" => $refresh_token,
        ]);
        $data     = $response->json();

        if (isset($data[ "access_token" ])) {
            //Cache::set(self::ACCESS_TOKEN, $data["access_token"], "EX", $data["expires_in"]);
            Cache::set(self::ACCESS_TOKEN, $data[ "access_token" ], $data[ "expires_in" ]);
        }

        return $data[ "access_token" ];
    }

    private static function setup() : Http|PendingRequest
    {
        $access_token = Cache::get(self::ACCESS_TOKEN) ?? self::access();

        return Http::withHeaders([
            "Authorization" => "Zoho-oauthtoken {$access_token}",
            "Content-Type"  => "application/json;charset=UTF-8;",
        ]);
    }

    private static function clean(array &$record)
    {

        foreach ($record as $key => $data) {
            if (!is_string($data)) {
                unset($record[$key]);
            }
        }
    }

    public static function vault(Vault $vault)
    {
        /** @var array<string, string> $record */
        $record = [];
        self::user($record, $vault->user);

        //$record["Vault_Title"] = $vault->title;
        //$record["Vault_Amount"] = $vault->capital->format();
        //$record["Vault_Duration"] = $vault->duration->label();

        //$record["Date"] = now()->toTimeString();
        self::clean($record);
        //Log::debug($record);

        return self::setup()->post("https://www.zohoapis.com/crm/v2/Leads", [ "data" => $record ]);
    }

    public static function rnpl(RNPL $rnpl)
    {
        /** @var array<string, string> $record */
        $record = [];
        static::user($record, $rnpl->user);

        $record[ "RNPL_Address_Of_Property" ] = $rnpl->address;
        $record[ "Rent_Amount" ]              = $rnpl->amount->format();
        $record[ "Type_of_Property" ]         = $rnpl->category;
        //$record[ "Bank_Statement" ]           = $rnpl->getFirstMediaUrl(RNPL::BANK_STATEMENT);
        //$record["Employment_ID"] = $rnpl->getFirstMediaUrl(RNPL::EMPLOYMENT_ID);

        //$record["Date"] = now()->toTimeString();
        self::clean($record);
        //Log::debug($record);

        return self::setup()->post("https://www.zohoapis.com/crm/v2/Leads", [ "data" => $record ])->json();
    }

    public static function user(array &$record, User $user)
    {
        /* $record->setFieldValue(L, $user->firstname);
        $record[Last_Name", $user->lastname);
        $record[Email", $user->email);
        $record[Phone", $user->phone);
        $record[Date_Of_Birth", $user->birthday_at);
        $record[Gender", $user->gender->label());
        $record[Next_Of_Kin", $user->next_of_kin);
        $record[Company_Name", $user->company_title);
        $record[Company_Address", $user->company_address);
        $record[Company_Position", $user->company_position);
        $record[Salary", $user->salary);
        $record[Government_ID", $user->getFirstMediaUrl(USER::GOVERNMENT));
        $record[Employment_ID", $user->getFirstMediaUrl(USER::EMPLOYMENT)); */

        $record[ "First_Name" ]    = $user->firstname;
        $record[ "Last_Name" ]     = $user->lastname;
        $record[ "Email" ]         = $user->email;
        $record[ "Phone" ]         = $user->phone->formatE164();
        $record[ "Date_of_Birth" ] = $user->birthday_at->toIso8601String();
        //$record["Gender"] = $user->gender->label();
        //$record["Street"] = $user->address;
        //$record["Next_Of_Kin"] = $user->next_of_kin;
        $record[ "Company" ] = $user->company_title;
        //$record["Company_Address"] = $user->company_address;
        //$record["Company_Position"] = $user->company_position;
        //$record["Government_ID"] = $user->getFirstMediaUrl(USER::GOVERNMENT);
        //$record["Employment_ID"] = $user->getFirstMediaUrl(USER::EMPLOYMENT);
        $record[ "Annual_Salary" ] = $user->salary?->format();

        //$record["LeadOwner"] = config("zoho.current_user_email");
        $record[ "Country" ] = "NG";
    }
}
