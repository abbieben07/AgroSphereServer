<?php

namespace App\Custom;

use Faker\Provider\Base;

class Faker extends Base
{
    public function digits(int $n = 1) : string
    {
        $digits = "";
        for ($i = 0; $i < $n; $i++) {
            $digits .= rand(0, 9);
        }

        return $digits;
    }
}