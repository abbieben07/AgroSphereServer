<?php

namespace App\Traits;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Summary of RequestTrait
 *
 * @var FormRequest $this
 */
trait RequestTrait
{
    public function fluentValidated()
    {
        return fluent($this->validated());
    }
}
