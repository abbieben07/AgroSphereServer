<?php

namespace App\Enums\User;

use App\Traits\EnumTrait;

enum GidType: string
{
    use EnumTrait;

    case NIN = "nin";
    case DLN = "dln";
    case VIN = "vin";
    case IPN = "ipn";

    public function label(): string
    {
        return match ($this) {
            self::NIN => "National Identification Number (NIN)",
            self::DLN => "Driver’s licence number (DLN)",
            self::VIN => "Voter identification number (VIN)",
            self::IPN => "International passport number (IPN)",
        };
    }
}
