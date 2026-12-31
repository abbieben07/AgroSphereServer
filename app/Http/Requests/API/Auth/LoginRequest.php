<?php

namespace App\Http\Requests\API\Auth;

use App\Traits\RequestTrait;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    use RequestTrait;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            "email"    => ["required", "string", "email", "max:255"],
            "channel"  => ["required", "in:web,mobile"],
            "password" => ["required", "string"],
            "remember" => ["sometimes", "boolean"],
            "device"   => ["required_if:channel,mobile", "string", "max:100"],
        ];
    }
}
