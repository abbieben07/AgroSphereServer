<?php

namespace App\Http\Requests\Admin\Admin;

class UpdateRequest extends CreateRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules["password"]);

        if ($this->route("admin")->is($this->user("admin"))) {
            $rules["role"][] = "in:admin";
        }

        return $rules;
    }
}
