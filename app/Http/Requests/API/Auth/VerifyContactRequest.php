<?php

namespace App\Http\Requests\API\Auth;

use App\Traits\RequestTrait;
use Illuminate\Foundation\Http\FormRequest;

class VerifyContactRequest extends FormRequest
{
    use RequestTrait;

    public function authorize(): bool
    {
        return $this->user()?->pendingContact() !== null;
    }

    public function rules(): array
    {
        return [
            "challenge_id" => $this->routeIs("api.contact.verify") ? ["required", "string", "size:64"] : ["missing"],
            "code"         => $this->routeIs("api.contact.verify") ? ["required", "string", "digits:6"] : ["missing"],
            "phone"        => ["missing"],
            "email"        => ["missing"],
            "channel"      => ["missing"],
        ];
    }

    public function messages(): array
    {
        return ["code.digits" => "Enter the six-digit code."];
    }
}
