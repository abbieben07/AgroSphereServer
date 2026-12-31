<?php

namespace App\Http\Requests\Profile;

use App\Http\Requests\ValidatesFarmerProfile;
use App\Traits\RequestTrait;
use Illuminate\Foundation\Http\FormRequest;

class SetupRequest extends FormRequest
{
    use RequestTrait;
    use ValidatesFarmerProfile;

    public function authorize(): bool
    {
        return $this->user()->canSetupProfile();
    }

    public function rules(): array
    {
        return $this->farmerProfileRules();
    }

    public function attributes(): array
    {
        return $this->farmerProfileAttributes();
    }

    public function messages(): array
    {
        return $this->farmerProfileMessages();
    }
}
