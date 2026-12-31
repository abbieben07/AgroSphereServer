<?php

namespace App\Http\Requests\Admin\Admin;

use App\Enums\Admin\Role;
use App\Traits\RequestTrait;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class CreateRequest extends FormRequest
{
    use RequestTrait;

    public function authorize(): bool
    {
        return $this->user("admin")?->can("manageAdmins") ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge(["email" => strtolower($this->email)]);
        }
    }

    public function rules(): array
    {
        return [
            "firstname" => ["required", "string", "max:255"],
            "lastname"  => ["required", "string", "max:255"],
            "email"     => ["bail", "required", "email", "max:255", Rule::unique("admins", "email")->ignore($this->route("admin"))],
            "role"      => ["required", Rule::enum(Role::class)],
            "password"  => ["required", "string", "confirmed", Password::defaults()],
        ];
    }

    public function messages(): array
    {
        return [
            "password.confirmed" => "The password confirmation does not match.",
        ];
    }
}
