<?php

use App\Enums\Plot\Soil;

it("provides plot soil textures as selectable values", function (): void {
    expect(Soil::values())->toHaveCount(12)
        ->and(Soil::from("loam"))->toBe(Soil::LOAM)
        ->and(Soil::asSelectArray())->toContain(["name" => "Sandy Clay Loam", "value" => Soil::SANDY_CLAY_LOAM])
        ->and(Soil::tryFrom("unknown"))->toBeNull();
});
