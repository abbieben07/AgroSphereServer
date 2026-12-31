<?php

namespace App\Enums\Crop;

use App\Traits\EnumTrait;

enum Pathway: string
{
    use EnumTrait;

    case C3  = "c3";
    case C4  = "c4";
    case CAM = "cam";

    public function label(): string
    {
        return $this->name;
    }
}
