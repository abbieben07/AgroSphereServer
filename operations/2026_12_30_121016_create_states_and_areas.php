<?php

declare(strict_types=1);

use App\Models\State;
use DragonCode\LaravelDeployOperations\Operation;
use Illuminate\Support\Facades\File;

return new class extends Operation
{
    public function __invoke(): void
    {
        $records = File::json(resource_path("json/areas.json"), JSON_THROW_ON_ERROR);

        foreach ($records as $title => $areas) {
            $state = State::firstOrCreate(["title" => $title]);

            foreach ($areas as $area) {
                $area = trim($area);
                $state->areas()->firstOrCreate(["title" => $area]);
            }
        }
    }

    public function withinTransactions(): bool
    {
        return true;
    }
};
