<?php

namespace App\Rules;

use Cknow\Money\Money;
use Illuminate\Contracts\Validation\Rule;

class MoneyRange implements Rule
{
    private Money $min;

    private Money $max;

    public function __construct(int $max = 10000, int $min = 10000)
    {
        $this->min = money_parse($min);
        $this->max = money_parse($max);
    }

    public function passes($attribute, $value)
    {
        return $this->max->lessThanOrEqual(money($value)->getMoney()) and $this->min->greaterThanOrEqual(money($value)->getMoney());
    }

    public function message(): string
    {
        return "The :attribute is invalid. The :attribute must be between {$this->max} and {$this->min}";
    }
}
