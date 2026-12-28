# Source Models

20 source-style Eloquent models share a near-identical shape. Anything
that diverges from this template is a bug or a TODO.

## Canonical Template

```php
<?php

namespace App\Models;

use App\Attributes\Model\Cached;
use App\Observers\FooObserver;
use App\Policies\FooPolicy;
use App\Services\FooService;
use App\Traits\SourceModel;
use Database\Factories\FooFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection as BaseCollection;

#[ObservedBy(FooObserver::class)]
#[UsePolicy(FooPolicy::class)]
class Foo extends Model
{
    /** @use HasFactory<FooFactory> */
    use HasFactory;
    use SourceModel;

    public string $description = 'Foo';

    #[Cached]
    public BaseCollection $emission   { get => FooService::getEmission($this); }
    #[Cached]
    public BaseCollection $emissions  { get => FooService::getEmissions($this); }
    #[Cached]
    public int            $equivalent { get => FooService::getEquivalent($this); }
    #[Cached]
    public BaseCollection $equivalents{ get => FooService::getEquivalents($this); }
}
```

## The 20 Source Models

| Model        | File                          | Service               |
| ------------ | ----------------------------- | --------------------- |
| Agriculture  | `app/Models/Agriculture.php`  | `AgricultureService`  |
| Boat         | `app/Models/Boat.php`         | `BoatService`         |
| Boiler       | `app/Models/Boiler.php`       | `BoilerService`       |
| Burning      | `app/Models/Burning.php`      | `BurningService`      |
| Car          | `app/Models/Car.php`          | `CarService`          |
| Cement       | `app/Models/Cement.php`       | `CementService`       |
| Combustor    | `app/Models/Combustor.php`    | `CombustorService`    |
| Cooking      | `app/Models/Cooking.php`      | `CookingService`      |
| Extinguisher | `app/Models/Extinguisher.php` | `ExtinguisherService` |
| Flaring      | `app/Models/Flaring.php`      | `FlaringService`      |
| Furnace      | `app/Models/Furnace.php`      | `FurnaceService`      |
| Gas          | `app/Models/Gas.php`          | `GasService`          |
| Generator    | `app/Models/Generator.php`    | `GeneratorService`    |
| Grid         | `app/Models/Grid.php`         | `GridService`         |
| Kiln         | `app/Models/Kiln.php`         | `KilnService`         |
| Machinery    | `app/Models/Machinery.php`    | `MachineryService`    |
| Refinery     | `app/Models/Refinery.php`     | `RefineryService`     |
| Truck        | `app/Models/Truck.php`        | `TruckService`        |
| Waste        | `app/Models/Waste.php`        | `WasteService`        |
| Water        | `app/Models/Water.php`        | `WaterService`        |

## Descriptions

Every source model should define a human-readable `description`
property. These labels are surfaced through `ResourceTrait`, so they
show up in the shared model payload automatically.

- Use the closest label from `resources/models/Catalog.ts` ->
  `SourceLabels` as the default source of truth
- Keep the description descriptive for UI copy, not just the short
  model name
- `Cooking` already uses `Cooking Equipment`; the other source models
  should follow the same pattern

## UI and Unit Conventions

- Fuel consumption labels should use `GJ` for energy content and `L`
  for liquid fuels. Avoid lowercased `Gj` and the spelled-out
  `litres` label in new UI copy.
- Gas emissions and CO₂e should render with the unit `ton`. Keep `t`
  for non-emission mass and throughput values such as boiler capacity
  in `t/hr`; use `g` only when the underlying metric is gram-scale.
- Generator and boiler pages are the current reference for source
  model UI structure: a muted overview surface, compact metric blocks,
  and aligned breakdown tables without nested card shells.
- Boiler capacity is tracked as `t/hr`; generator capacity stays in
  `kVA`. Keep those units distinct in forms and tables.
- Kiln `*_cap` fields are fuel-specific hourly capacities: natural gas
  uses `GJ/hr`, liquid fuels use `L/hr`, and biomass or coal use `t/hr`.
  Use `$render.figure` for kiln consumption and capacity, and
  `$render.metric(..., 'ton', 0)` for CO2e and all emissions.
- Furnace has the same eight fuel and capacity pairs as Kiln. Preserve
  its `Wood & Biomass` label, render consumption/capacity with
  `$render.figure`, and render CO2e and emissions with
  `$render.metric(..., 'ton', 0)`.
- Combustor uses that same eight-row pattern and unit mapping as
  Furnace. Keep the create/update pages explicit instead of looped,
  split the single page into overview, charts, and breakdown widgets,
  and render consumption/capacity with `$render.figure` while CO2e,
  greenhouse gases, and pollutants use `$render.metric(..., 'ton', 0)`.
- Boat follows the same unit discipline as the other fuel models:
  keep usage labels in `L`, emission totals in `ton`, and prefer explicit form
  rows when there are only a few fuel entries to show.
- Car uses the same helper split as boat and generator: plain counts
  stay on `$render.figure(...)`, emissions and equivalents use
  `$render.metric(..., 'ton', 0)`, and the single page should remain a
  thin composition layer.
- Burning follows the same pattern with a lighter form surface:
  keep its three fuel rows explicit, show the literal `ton` unit in
  the helper copy, and split the single page into overview, charts,
  and breakdown widgets.
- Grid should stay equally explicit but simpler: keep its two
  electricity rows inline on create/update, use `kWh` as the raw unit
  for both, split the single page into overview, charts, and breakdown
  widgets, and render emissions and CO2e in `ton`.
- Cement follows the same split widget pattern, but each row pairs raw
  fuel consumption in `GJ`, `L`, or `t` with a matching `*_count`
  field that the UI should label as Total Capacity in `Fuel/hr`. Keep those paired fields explicit on create/update and
  render emissions and CO2e in `ton`.
- Waste follows the same split widget pattern, but each row pairs
  `Amount Received` in `ton` with `Degradable Organic Carbon` in `%`.
  Keep the create/update pages explicit and inline, and render CO2e,
  greenhouse gases, and air pollutants with `$render.metric(..., 'ton', 0)`.
- Cooking should mirror that structure, but its unit copy is mixed:
  use `GJ` for natural gas, `L` for liquid fuels, and `kg` for wood
  biomass; keep emissions and CO₂e in `ton`, and keep the create/update
  pages explicit and inline rather than routed through a shared form
  widget.
- Truck uses `Fleet Size` for every vehicle-count field. Render it as
  a plain figure without an SI suffix, keep all truck fuel consumption
  in `L`, and render CO₂e, greenhouse gases, and air pollutants with
  `$render.metric(..., 'ton', 0)`.
- Machinery uses `Equipment Count` for its unitless count fields and
  `L` for every fuel-consumption field. Keep create/update rows
  explicit and use the same overview, chart, and aligned-breakdown
  structure as Truck; all emission outputs use `ton`.
- Flaring uses four explicit source groups: natural/other gas crossed
  with flared/vented. Display source amounts in `kg`, composition ratios
  in `%`, and CO₂e, greenhouse gases, and pollutants in `ton`.
- Water uses `Persons Served` for every unitless `*_count` field and
  `ton` for each paired water quantity. Keep its ten pathways grouped
  as discharge, biological treatment, and residual handling.
- For plain numeric display in source-model detail pages, use the
  global `$render.figure(...)` helper. Reserve `$render.date(...)` for
  timestamps and append the unit label in the template after the
  rendered figure.
- Prefer the shared `surface-box` and `table-col-*` classes from
  `resources/scss/app.scss` over page-local duplicate styling.

## Adding a New Source Model

1. Create the migration
   `database/migrations/<timestamp>_create_<table>s_table.php`
2. Create the model in `app/Models/<Foo>.php` (use the template above)
3. Create `app/Services/<Foo>Service.php` with the four `get*` methods
4. Create `app/Observers/<Foo>Observer.php`
5. Create `app/Policies/<Foo>Policy.php`
6. Create `database/factories/<Foo>Factory.php`
7. Add a 1:1 relationship on `Entry`:

    ```php
    public function foo(): HasOne
    {
        return $this->hasOne(Foo::class);
    }
    ```

8. Add a `HasManyThrough` on `Catalog`:

    ```php
    public function foos(): HasManyThrough
    {
        return $this->hasManyThrough(Foo::class, Entry::class);
    }
    ```

9. Add a property doc line on `Entry` and `Catalog` PHPDoc blocks
10. Add a `getUrlAttribute` test for the routes
11. Add a `description` label that matches the catalog source label

## Refactoring Across All 20

When changing anything that touches every source model (renaming the
trait, swapping the service signature, etc.) — see
`refactor-recipes.md#bulk-rename-across-source-models`.
