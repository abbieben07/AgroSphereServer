<?php

namespace App\Rules;

use App\Custom\Vendors\Prembly;
use Illuminate\Contracts\Validation\Rule;

class BankCode implements Rule
{
    public function __construct()
    {
        //
    }

    public function passes($attribute, $value)
    {
        return app()->environment([ "production", "staging" ]) ? !is_null(Prembly::bank($value)) : true;
    }

    public function message()
    {
        return "The :value is invalid. Please select a new :attribute.";
    }

    public static function handle() : string
    {
        return "bank_code";
    }

    public static function docs() : array
    {
        return [
            "description" => "The Data must be a valid code from the banks list.",
            "example"     => "214"
        ];
    }
}
