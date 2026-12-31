<?php

use App\Enums\Crop\Stage;
use App\Models\Crop;
use App\Models\Cultivation;
use App\Models\Farm;
use App\Models\Plot;
use App\Models\Season;
use App\Models\Variety;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function (): void {
    $this->boundary = [
        "type"        => "Polygon",
        "coordinates" => [[[3, 6], [3.001, 6], [3.001, 6.001], [3, 6]]],
    ];
});

it("calculates farm hectares from its plots and keeps the administrative area", function (): void {
    $farm = Farm::factory()->create([
        "latitude"         => 6,
        "longitude"        => 3,
        "boundary"         => $this->boundary,
        "declared_area_ha" => 100,
        "metadata"         => ["source" => "survey"],
    ])->refresh();

    expect($farm->size_ha)->toBe(0.0)
        ->and($farm->area->code)->toBe($farm->area_code)
        ->and($farm->latitude)->toBe("6.0000000")
        ->and($farm->longitude)->toBe("3.0000000")
        ->and($farm->boundary)->toEqual($this->boundary)
        ->and($farm->metadata)->toBe(["source" => "survey"]);

    $first  = Plot::factory()->for($farm)->create(["boundary" => $this->boundary]);
    $second = Plot::factory()->for($farm)->create();
    Plot::factory()->for(Farm::factory())->create(["boundary" => $this->boundary]);

    expect($first->area)->toBeBetween(0.60, 0.62)
        ->and($second->area)->toBeNull()
        ->and($farm->size_ha)->toEqualWithDelta($first->area, 0.000001);

    $second->update(["boundary" => [
        "type"        => "Polygon",
        "coordinates" => [[[3, 6], [3.001, 6.001], [3, 6.001], [3, 6]]],
    ]]);

    $total = $first->area + $second->area;

    expect($farm->size_ha)->toEqualWithDelta($total, 0.000001)
        ->and(Farm::withSize()->findOrFail($farm->id)->size_ha)->toEqualWithDelta($total, 0.000001);

    $first->delete();

    $this->assertSoftDeleted($first);
    expect($farm->size_ha)->toEqualWithDelta($second->area, 0.000001)
        ->and(Farm::withSize()->findOrFail($farm->id)->size_ha)->toEqualWithDelta($second->area, 0.000001)
        ->and(Schema::hasColumn("farms", "size_ha"))->toBeFalse()
        ->and(Schema::hasColumn("plots", "area"))->toBeFalse()
        ->and(Schema::hasColumn("cultivations", "area"))->toBeFalse();

    $first->restore();
    expect($farm->size_ha)->toEqualWithDelta($total, 0.000001);
});

it("soft deletes and restores agricultural records", function (string $model): void {
    $record = $model::factory()->create();
    $record->delete();

    $this->assertSoftDeleted($record);
    expect($model::find($record->id))->toBeNull();

    $record->restore();

    expect($model::findOrFail($record->id)->is($record))->toBeTrue();
})->with([Farm::class, Plot::class, Crop::class, Variety::class, Season::class, Cultivation::class]);

it("supports a whole farm cultivation without a plot or variety", function (): void {
    $crop = Crop::factory()->create([
        "temperature"   => ["min" => 20, "max" => 30],
        "growth_stages" => ["emergence", "flowering"],
    ]);

    $cultivation = Cultivation::factory()->for($crop)->create([
        "plot_id"    => null,
        "variety_id" => null,
        "planted_at" => "2026-05-01",
        "boundary"   => $this->boundary,
    ])->refresh();

    expect($cultivation->plot)->toBeNull()
        ->and($cultivation->variety)->toBeNull()
        ->and($cultivation->area)->toBeBetween(0.60, 0.62)
        ->and($cultivation->planted_at->toDateString())->toBe("2026-05-01")
        ->and($cultivation->crop->temperature["min"])->toBe(20)
        ->and($cultivation->crop->growth_stages->all())->toBe([Stage::EMERGENCE, Stage::FLOWERING])
        ->and($cultivation->farm->cultivations->sole()->is($cultivation))->toBeTrue()
        ->and($cultivation->season->cultivations->sole()->is($cultivation))->toBeTrue();
});

it("links plots and crop varieties to their cultivation", function (): void {
    $this->seed(DatabaseSeeder::class);

    $cultivation = Cultivation::latest("id")->firstOrFail();

    expect($cultivation->plot->farm->is($cultivation->farm))->toBeTrue()
        ->and($cultivation->variety->crop->is($cultivation->crop))->toBeTrue()
        ->and($cultivation->season)->toBeInstanceOf(Season::class)
        ->and($cultivation->farm->farmable)->not->toBeNull()
        ->and($cultivation->farm->location["type"])->toBe("Polygon")
        ->and($cultivation->plot->cultivations->contains($cultivation))->toBeTrue()
        ->and($cultivation->variety->cultivations->contains($cultivation))->toBeTrue()
        ->and($cultivation->crop->cultivations->contains($cultivation))->toBeTrue();
});

it("reuses existing plots, varieties and seasons", function (): void {
    Plot::factory()->create();
    Variety::factory()->create();
    Season::factory()->create();

    $plots     = Plot::pluck("id");
    $varieties = Variety::pluck("id");
    $seasons   = Season::pluck("id");

    $cultivation = Cultivation::factory()->create();

    expect($plots->contains($cultivation->plot_id))->toBeTrue()
        ->and($varieties->contains($cultivation->variety_id))->toBeTrue()
        ->and($seasons->contains($cultivation->season_id))->toBeTrue();
});

it("rejects a plot from another farm", function (): void {
    Cultivation::factory()->for(Plot::factory())->for(Farm::factory())->create();
})->throws(QueryException::class, "23503");

it("rejects a variety from another crop", function (): void {
    Cultivation::factory()->for(Variety::factory())->for(Crop::factory())->create();
})->throws(QueryException::class, "23503");

it("rejects a season ending before it starts", function (): void {
    Season::factory()->create(["starts_at" => "2026-04-01", "ends_at" => "2026-03-01"]);
})->throws(ValidationException::class, "The season cannot end before it starts.");
