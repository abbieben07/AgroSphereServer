<?php

use App\Enums\Crop\Category;
use App\Enums\Crop\Lifecycle;
use App\Enums\Crop\Pathway;
use App\Enums\Crop\Stage;
use App\Enums\Plot\Soil;
use App\Models\Crop;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

it("stores crop classifications and ordered lists of soils and stages", function (): void {
    $crop = Crop::factory()->create([
        "name"                   => "Maize",
        "category"               => Category::CEREAL,
        "lifecycle"              => Lifecycle::ANNUAL,
        "photosynthetic_pathway" => Pathway::C4,
        "soil_types"             => [Soil::LOAM, Soil::SANDY_LOAM],
        "growth_stages"          => ["emergence", "flowering"],
    ])->refresh();

    expect($crop->category)->toBe(Category::CEREAL)
        ->and($crop->lifecycle)->toBe(Lifecycle::ANNUAL)
        ->and($crop->photosynthetic_pathway)->toBe(Pathway::C4)
        ->and(Pathway::CAM->label())->toBe("CAM")
        ->and($crop->soil_types->all())->toBe([Soil::LOAM, Soil::SANDY_LOAM])
        ->and($crop->growth_stages->all())->toBe([Stage::EMERGENCE, Stage::FLOWERING])
        ->and($crop->toArray()["soil_types"])->toBe(["loam", "sandy_loam"])
        ->and($crop->toArray()["growth_stages"])->toBe(["emergence", "flowering"]);
});

it("derives the scientific name only when both parts are present", function (): void {
    $crop = Crop::factory()->create(["genus" => "zea", "species" => "MAYS"])->refresh();

    expect(Schema::hasColumn("crops", "scientific_name"))->toBeFalse()
        ->and($crop->isFillable("scientific_name"))->toBeFalse()
        ->and($crop->scientific_name)->toBe("Zea mays")
        ->and($crop->toArray()["scientific_name"])->toBe("Zea mays");

    $crop->species = null;
    expect($crop->scientific_name)->toBeNull();

    $crop->species = "mays";
    $crop->genus   = "";
    expect($crop->scientific_name)->toBeNull();
});

it("rejects an unknown crop lifecycle", function (): void {
    new Crop(["lifecycle" => "invalid"]);
})->throws(ValueError::class);
