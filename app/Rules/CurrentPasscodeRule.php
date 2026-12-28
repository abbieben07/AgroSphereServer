<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;
use Illuminate\Support\Facades\Hash;

class CurrentPasscodeRule implements Rule
{
    private $user;

    public function __construct()
    {
        $this->user = auth()->user();
    }

    public function passes($attribute, $value)
    {
        return Hash::check($value, $this->user->passcode);
    }

    public function message()
    {
        return "The current passcode is incorrect.";
    }

    public static function handle() : string
    {
        return "current_passcode";
    }

    public static function docs() : array
    {
        return [
            "description" => "The Data must be the User\"s current passcode",
            "example"     => "123456"
        ];
    }
}