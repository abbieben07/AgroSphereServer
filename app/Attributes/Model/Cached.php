<?php

namespace App\Attributes\Model;

use Attribute;

#[Attribute(Attribute::TARGET_PROPERTY)]
class Cached
{
    public function __construct(public int $minutes = 10, public ?string $key = null)
    {
    }
}
