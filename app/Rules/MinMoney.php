<?php

namespace App\Rules;

use Cknow\Money\Money;
use Illuminate\Contracts\Validation\Rule;

class MinMoney implements Rule
{
    public Money $money;

    public function __construct(int $money = 10000)
    {
        $this->money = money_parse($money);
    }

    public function passes($attribute, $value)
    {
        return $this->money->lessThanOrEqual(money($value));
    }

    public function message()
    {
        return "The :attribute must be more than {$this->money}, :value was given";
    }
}
