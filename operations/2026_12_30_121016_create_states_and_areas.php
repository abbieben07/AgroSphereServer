<?php

declare(strict_types=1);

use App\Models\State;
use DragonCode\LaravelDeployOperations\Operation;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

return new class extends Operation
{
    public function __invoke(): void
    {
        $records = File::json(resource_path("json/areas.json"), JSON_THROW_ON_ERROR);

        foreach ($records as $label => $areas) {
            $state = State::firstOrCreate(["label" => $label], [
                "code" => Str::upper(Str::slug($label)),
            ]);

            foreach ($areas as $area) {
                $area = trim($area);
                $code = substr($state->code, 0, 3) . "-" . Str::upper(Str::slug($area));

                $state->areas()->firstOrCreate(["label" => $area], [
                    "code" => rtrim(substr($code, 0, 20), "-"),
                ]);
            }
        }
    }

    public function withinTransactions(): bool
    {
        return true;
    }
};
