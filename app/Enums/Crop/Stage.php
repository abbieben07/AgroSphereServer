<?php

namespace App\Enums\Crop;

use App\Traits\EnumTrait;

enum Stage: string
{
    use EnumTrait;

    case GERMINATION             = "germination";
    case EMERGENCE               = "emergence";
    case LEAF_DEVELOPMENT        = "leaf_development";
    case TILLERING               = "tillering";
    case BRANCHING               = "branching";
    case STEM_ELONGATION         = "stem_elongation";
    case VEGETATIVE_PROPAGATION  = "vegetative_propagation";
    case INFLORESCENCE_EMERGENCE = "inflorescence_emergence";
    case FLOWERING               = "flowering";
    case FRUIT_DEVELOPMENT       = "fruit_development";
    case GRAIN_FILLING           = "grain_filling";
    case RIPENING                = "ripening";
    case MATURITY                = "maturity";
    case SENESCENCE              = "senescence";
    case DORMANCY                = "dormancy";
}
