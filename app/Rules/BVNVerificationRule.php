<?php

namespace App\Rules;

use App\Custom\Vendors\Prembly;
use Illuminate\Contracts\Validation\Rule;

class BVNVerificationRule implements Rule
{
    private $user;

    public function __construct()
    {
        $this->user = auth()->user();
    }

    public function passes($attribute, $value)
    {
        return app()->environment([ "production", "staging" ]) ? !is_null(Prembly::bvn($this->user, $value)) : true;
    }

    public function message() : string
    {
        return "Verification details mismatch. Please check and try again";
    }

    public static function handle() : string
    {
        return "bvn";
    }

    public static function docs() : array
    {
        return [
            "description" => "The Data must be a valid BVN number",
            "example"     => "12345678901"
        ];
    }
}
