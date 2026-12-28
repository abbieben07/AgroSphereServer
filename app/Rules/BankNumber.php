<?php

namespace App\Rules;

use App\Custom\Vendors\Prembly;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\Rule;

class BankNumber implements DataAwareRule, Rule
{
    protected $data = [];

    public function __construct()
    {
        //
    }

    public function setData(array $data) : static
    {
        $this->data = $data;

        return $this;
    }

    public function passes($attribute, $value)
    {
        return app()->environment([ "production", "staging" ]) ? Prembly::account($this->data[ "code" ], $value) : true;
    }

    public function message()
    {
        return "This :value is not a valid NUNBAN for the selected bank. Please enter a new :attribute.";
    }

    public static function handle() : string
    {
        return "bank_number";
    }

    public static function docs() : array
    {
        return [
            "description" => "The Data must be a valid NUBAN number",
            "example"     => "4444444444"
        ];
    }
}
