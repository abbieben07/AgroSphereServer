<?php

namespace App\Http\Requests\Admin\User;

class UpdateRequest extends CreateRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules["password"]);

        return $rules;
    }
}
