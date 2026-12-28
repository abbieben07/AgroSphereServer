<?php

namespace App\Rules;

use App\Enums\User\GID;
use App\Models\User;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\Rule;

class GIDVerificationRule implements Rule, DataAwareRule
{
    protected $data = [];

    private ?User $user;

    public function __construct()
    {
        $this->user = auth()->user();
    }

    public function setData($data) : void
    {
        $this->data = $data;
    }

    public function passes($attribute, $value)
    {
        return app()->environment(["production", "staging"]) ? GID::verify($this->user, GID::from($this->data["type"]), $value) : true;
    }

    public function message()
    {
        return "Verification details mismatch. Please check and try again";
    }

    public static function handle() : string
    {
        return "gid";
    }

    public static function docs() : array
    {
        return [
            "description" => "The Data must be a valid Government issued ID number",
            "example"     => "12345678901"
        ];
    }
}