<?php

namespace App\Enums\Crop;

use App\Traits\EnumTrait;

enum Category: string
{
    use EnumTrait;

    case CEREAL         = "cereal";
    case PULSE          = "pulse";
    case ROOT_AND_TUBER = "root_and_tuber";
    case VEGETABLE      = "vegetable";
    case FRUIT          = "fruit";
    case NUT            = "nut";
    case OILSEED        = "oilseed";
    case SUGAR          = "sugar";
    case FIBRE          = "fibre";
    case BEVERAGE       = "beverage";
    case SPICE          = "spice";
    case MEDICINAL      = "medicinal";
    case FORAGE         = "forage";
    case ORNAMENTAL     = "ornamental";
    case OTHER          = "other";
}
