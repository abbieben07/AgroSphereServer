<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Validator;

class Recaptcha implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    public function passes($attribute, $value)
    {
        if (app()->environment("local")) {
            return true;
        }

        $payload  = [
            "secret"   => config("recaptcha.secret"),
            "response" => $value,
            "remoteip" => request()->ip(),
        ];
        $response = Http::asForm()->post("https://www.google.com/recaptcha/api/siteverify", $payload);

        return (bool) $response->json()["success"];
    }

    public function message() : string
    {
        return "We cannot verify that you are human, please try again";
    }

    public static function handle() : string
    {
        return "recaptcha";
    }

    public function validate(string $attribute, $value, $params, Validator $validator) : bool
    {
        $handle = $this->handle();

        $validator->setCustomMessages([
            $handle => $this->message(),
        ]);

        return $this->passes($attribute, $value);
    }
}