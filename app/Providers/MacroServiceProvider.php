<?php

namespace App\Providers;

use App\Custom\Datatable;
use App\Custom\Dusk\Select2;
use App\Custom\Lists;
use App\Custom\Lister;
use App\Custom\Router;
use App\Custom\Select;
use Illuminate\Database\Eloquent\Builder as Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;

// use Laravel\Scout\Builder as Scout;

class MacroServiceProvider extends ServiceProvider
{
    /**
     * Register the applications scout macros.
     *
     * @return void
     */
    public function boot()
    {

        Str::macro("randomInt", fn ($count) => rand(pow(10, $count - 1), pow(10, $count) - 1));

        Str::macro("similar", function (string $a, ?string $b): bool {
            if (empty($b) or is_null($b)) {
                return false;
            }

            return Str::of($a)->trim()->lower()->toString() === Str::of($b)->trim()->lower()->toString();
        });

        Str::macro("similarAll", function (string $a, ?array $b): bool {
            if (empty($b) or is_null($b)) {
                return false;
            }
            foreach ($b as $value) {
                if (! Str::similar($a, $value)) {
                    return false;
                }
            }

            return false;
        });

        Str::macro("similarAny", function (string $a, ?array $b): bool {
            if (empty($b) or is_null($b)) {
                return false;
            }
            foreach ($b as $value) {
                if (Str::similar($a, $value)) {
                    return true;
                }
            }

            return false;
        });

        Str::macro("token", function (int $length = 6): string {
            $token = "";
            foreach (range(0, $length - 1) as $i) {
                $token .= rand(0, 9);
            }

            return $token;
        });

        Blueprint::macro("updateEnum", function (string $column, array $options, int $length = 40) {
            /** @var Blueprint $this */
            $table      = $this->getTable();
            $constraint = "{$table}_{$column}_check";

            $values = collect($options)->map(fn ($item) => "'{$item}'")->implode(",");

            if (app()->environment(["local", "development", "staging", "production"])) {
                // DB::transaction(function () use ($table, $column, $constraint, $length, $values) {
                DB::statement("DO $$ BEGIN IF EXISTS (SELECT 1 FROM pg_constraint WHERE conname = '{$constraint}' AND conrelid = '{$table}'::regclass) THEN ALTER TABLE {$table} DROP CONSTRAINT {$constraint}; END IF; END $$;");
                // DB::statement("ALTER TABLE {$table} DROP CONSTRAINT {$constraint};");
                DB::statement("ALTER TABLE {$table} RENAME COLUMN {$column} TO _{$column}");
                DB::statement("ALTER TABLE {$table} ADD COLUMN {$column} VARCHAR($length) CHECK ({$column} IN ({$values}));");
                DB::statement("UPDATE {$table} SET {$column} = _{$column}::text");
                DB::statement("ALTER TABLE {$table} DROP COLUMN _{$column}");
                // });
            }
        });

        // ================================================================
        // Route Blueprint Modifications
        // ================================================================
        Route::macro("plural", fn () => Str::of("Mango")->plural());

        Route::macro("routes", fn (string $name, string $controller, array $options = []) => Router::routes($name, $controller, $options));
        // ================================================================
        // Request Blueprint Modifications
        // ================================================================
        Request::macro("active", fn ($route) => $this->route()->named($route) ? "active" : "");

        // ================================================================
        // Collections Modifications
        // ================================================================

        /**
         * @mixin Collection
         *
         * @method sumMoney(string $column)
         *
         * @var Collection $this
         */
        Collection::macro("sumMoney", fn (string $column) => money_parse($this->sum(fn ($data) => $data?->{$column}?->getAmount())));

        Collection::macro("members", function () {
            /** @var Collection $this */
            return $this->pluck("members")->flatten();
        });

        Collection::macro("toDatatable", function (Request $request, $attributes, $where = []) {
            /** @var Collection $this */
            $search    = $request["search"]["value"];
            $offset    = $request["start"];
            $number    = $request["length"];
            $orderable = $request->query("orderable");
            $orderby   = $request["columns"][$request["order"][0]["column"]]["name"];
            $order     = $request["order"][0]["dir"];
            $filter    = $request["filter"] ?? "all";
            $trashed   = $request["trash"] === "true";

            $collection = $this;
            $total      = $this->count();

            if (! empty($search)) {
                $collection = $collection->search($search);
            }

            if ($trashed) {
                $collection = $collection->onlyTrashed();
            }

            if ($orderable) {
                $collection = $collection->orderby($orderby, $order);
            }

            if ($filter !== "all") {
                $collection = $collection->where("", $filter);
            }

            if (! empty($where)) {
                foreach ($where as $field => $condition) {
                    $collection->where($field, $condition);
                }
            }

            $filtered = $collection->count();
            $objects  = $collection->map->get($attributes)->take($number)->skip($offset);

            $data = [];

            foreach ($objects as $key => $object) {
                foreach ($attributes as $index => $attribute) {
                    if (is_string($index) && method_exists($object, $index)) {
                        $data[$key][$index] = $object->$attribute($attribute);
                    } elseif (method_exists($object, $attribute)) {
                        $data[$key][$attribute] = $object->$attribute();
                    } else {
                        data_set($data[$key], $attribute, data_get($object, $attribute));
                    }
                }
            }

            $result = ["data" => $data, "recordsFiltered" => $filtered, "recordsTotal" => $total];

            return response()->json($result);
        });

        Collection::macro("props", function ($attributes) {
            /**
             * @var Collection $this
             */
            return $this->map(
                function ($item) use ($attributes) {
                    $result = [];
                    foreach ($attributes as $attribute) {
                        data_set($result, $attribute, data_get($item, $attribute));
                    }

                    return $result;
                }
            );
        });

        Collection::macro("paginate", function ($perPage, $page = null, $total = null, $pageName = "page") {
            /**
             * @var Collection $this
             */
            $page = $page ?: LengthAwarePaginator::resolveCurrentPage($pageName);

            return new LengthAwarePaginator(
                $this->forPage($page, $perPage),
                $total ?: $this->count(),
                $perPage,
                $page,
                [
                    "path"     => LengthAwarePaginator::resolveCurrentPath(),
                    "pageName" => $pageName,
                ]
            );
        });

        // ================================================================
        // Model Modifications
        // ================================================================

        /**
         * @mixin Model
         *
         * @method columns()
         *
         * @var Model $this
         */
        Model::macro("columns", fn () => $this->getConnection()->getSchemaBuilder()->getColumnListing($this->getModel()->getTable()));

        Model::macro("search", fn (string $search) => $this->getModel()->search($search));

        /**
         * @mixin Model
         *
         * @method columns()
         *
         * @var Model $this
         */
        Model::macro("toDatatable", fn (Request $request, $with = []): JsonResponse => Datatable::toDatatable($request, $this, $with));

        /**
         * @mixin Model
         *
         * @method static toEditor()
         *
         * @var Model $this
         */
        Model::macro("toEditor", fn (Request $request, $action = null): JsonResponse => Datatable::toEditor($request, $this, $action));

        /**
         * @mixin Model
         *
         * @method toSelect2(Request $request, ?array $attributes, ?array where)
         *
         * @var Model $this
         */
        Model::macro("toSelect2", fn (Request $request, ?array $attributes = [], ?array $where = []): JsonResponse => Select::toSelect2($request, $this, $attributes, $where));

        /**
         * @mixin Model
         *
         * @method columns()
         *
         * @var Model $this
         */
        Model::macro("toList", fn (Request $request, $with = []): JsonResponse => Lists::toList($request, $this, $with));

        Model::macro("clean", function () {
            /** @var Model $this */
            foreach ($this->getModel()->getAttributes() as $key => $attribute) {
                if (! in_array(($key), $this->columns())) {
                    unset($this->getModel()->$key);
                }
            }
        });

        if (\class_exists(Browser::class)) {

            Browser::macro("select2",
                /** @var Browser $this */
                fn ($field, $value = null, $wait = 5, $suffix = " + .select2"): Browser => Select2::select($this, $field, $value, $wait, $suffix)
            );
        }
    }
}
