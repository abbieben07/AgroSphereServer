<?php

namespace App\Rules;

use Cknow\Money\Money;
use Illuminate\Contracts\Validation\Rule;

class MaxMoney implements Rule
{
    public Money $money;

    public function __construct(int $money = 10000)
    {
        $this->money = money_parse($money);
    }

    public function passes($attribute, $value)
    {
        return $this->money->greaterThanOrEqual(money($value));
    }

    public function message() : string
    {
        return "The :attribute is too much, :attribute must be less than {$this->money}";
    }

    public static function handle() : string
    {
        return "max_money";
    }


}