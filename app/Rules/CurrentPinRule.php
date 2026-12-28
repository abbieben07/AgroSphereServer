<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;
use Illuminate\Support\Facades\Hash;

class CurrentPinRule implements Rule
{
    private $user;
    public function __construct()
    {
        $this->user = auth()->user();
    }

    public function passes($attribute, $value)
    {
        return Hash::check($value, $this->user->pin);
    }

    public function message()
    {
        return "The current pin is invalid.";
    }

    public static function handle() : string
    {
        return "current_pin";
    }

    public static function docs() : array
    {
        return [
            "description" => "The Data must be the User\"s current pin",
            "example"     => "1234"
        ];
    }
}