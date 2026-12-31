<?php

use App\Models\State;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

it("imports each area once under its state and preserves existing codes", function (): void {
    $state     = State::firstOrCreate(["label" => "Imo"], ["code" => "IM"]);
    $area      = $state->areas()->firstOrCreate(["label" => "Mbaitoli"], ["code" => "IM-MB"]);
    $operation = require glob(base_path("operations/*_create_states_and_areas.php"))[0];

    $operation();
    $operation();

    $records = File::json(resource_path("json/areas.json"));
    $states  = State::with("areas")->whereIn("label", array_keys($records))->get();

    expect($states)->toHaveCount(count($records))
        ->and($state->fresh()->code)->toBe($state->code)
        ->and($state->areas()->where("label", "Mbaitoli")->sole()->code)->toBe($area->code);

    foreach ($states as $record) {
        $labels = collect($records[$record->label])->map(fn (string $label): string => trim($label))->unique()->values();

        expect($record->areas->pluck("label")->intersect($labels)->values()->all())->toEqualCanonicalizing($labels->all());
    }
});
