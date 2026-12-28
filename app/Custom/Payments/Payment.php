<?php

namespace App\Custom\Payments;

use App\Custom\Vendors\Anchor;
use App\Custom\Vendors\Flutterwave;
use App\Enums\Transaction\Type;
use App\Models\Account;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Payment
{
    const REFERENCE = "payment_reference";

    const PLATFORM = "payment_platform";

    const PID = "payment_pid";

    public static function reference(Type $type = Type::DEBIT): string
    {
        $text = Str::random(20);

        $env = match (app()->environment()) {
            "production"  => "PROD",
            "staging"     => "STAG",
            "development" => "DEV",
            "testing"     => "TEST",
            default       => "LOCAL"
        };

        return "STACS|{$env}|{$text}";
    }

    public static function banks(): Collection
    {
        return collect(json_decode(file_get_contents(resource_path("json/banks.json")), true));
    }

    public static function bank(Account $account): ?array
    {
        if ($account->hasNIP()) {
            return self::getBankWithNIP($account->nip);
        } elseif ($account->hasCode()) {
            return self::getBankWithCode($account->code);
        } else {
            abort(500, "Error fetching Bank details");
        }
    }

    public static function getBankWithCode($code): ?array
    {
        return self::banks()->firstWhere(fn ($item) => $item["code"] == $code);
    }

    public static function getBankWithNIP($nip): ?array
    {
        return self::banks()->firstWhere(fn ($item) => $item["nip"] == $nip);
    }

    public static function getBankNameWithCode($code): ?string
    {
        return data_get(self::getBankWithCode($code), "name");
    }

    public static function getBankNameWithNIP($nip): ?string
    {
        return data_get(self::getBankWithNIP($nip), "name");
    }


    public static function account(Account $account): ?array
    {
        if ($account->hasNIP()) {
            return Anchor::getBankAccount($account);
        } elseif ($account->hasCode()) {
            return Flutterwave::account($account);
        } else {
            abort(500, "Error fetching Bank Account details");
        }

    }

    public static function checkAccount(string $number, ?string $code, ?string $nip): ?array
    {
        $account = new Account([ "code" => $code, "nip" => $nip, "number" => $number ]);
        return self::account($account);
    }
}