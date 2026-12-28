<?php

namespace App\Http\Requests\Auth;

use App\Traits\RequestTrait;
use Illuminate\Foundation\Http\FormRequest;

class RecoverPasswordRequest extends FormRequest
{
    use RequestTrait;

    public function rules(): array
    {
        return ["email" => ["required", "string", "email", "max:255"]];
    }
}
