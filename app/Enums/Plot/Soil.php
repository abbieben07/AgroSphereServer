<?php

namespace App\Enums\Plot;

use App\Traits\EnumTrait;

enum Soil: string
{
    use EnumTrait;

    case SAND            = "sand";
    case LOAMY_SAND      = "loamy_sand";
    case SANDY_LOAM      = "sandy_loam";
    case LOAM            = "loam";
    case SILT_LOAM       = "silt_loam";
    case SILT            = "silt";
    case SANDY_CLAY_LOAM = "sandy_clay_loam";
    case CLAY_LOAM       = "clay_loam";
    case SILTY_CLAY_LOAM = "silty_clay_loam";
    case SANDY_CLAY      = "sandy_clay";
    case SILTY_CLAY      = "silty_clay";
    case CLAY            = "clay";
}
