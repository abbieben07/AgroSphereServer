# Model Families

This file captures the patterns that show up across `app/Models/` so
agents do not have to re-learn them from scratch on every task.

## The Main Families

### Source models

The 20 emission-source models are the most regular part of the model
layer:

`Agriculture`, `Boat`, `Boiler`, `Burning`, `Car`, `Cement`,
`Combustor`, `Cooking`, `Extinguisher`, `Flaring`, `Furnace`, `Gas`,
`Generator`, `Grid`, `Kiln`, `Machinery`, `Refinery`, `Truck`,
`Waste`, `Water`.

Common shape:

- `extends Model`
- `use HasFactory;`
- `use SourceModel;`
- `#[Cached]` computed properties for `emission`, `emissions`,
  `equivalent`, and `equivalents`
- a matching `App\Services\{Name}Service`
- an observer and policy for most models
- a human-readable `public string $description`

### Catalog and Entry

`Catalog` and `Entry` are the structural backbone of the emissions
domain.

- `Catalog` groups a company reporting period
- `Entry` links a `Catalog` to a `Facility`
- `Entry` owns the 1:1 source-model relations
- `Catalog` exposes `hasManyThrough` access to each source model
- both models carry large PHPDoc blocks that should stay in sync with
  the source-model list

### Support models

These models follow their own local conventions and should be edited
with their sibling files in mind:

- `Activity` is an audit log model with cached `description` and
  `description_html`
- `Transaction` is a scoped money model with enums and custom status
  helpers
- `Certificate` uses media-library support and has date/status accessors
- `Fee` is a money-backed pricing model
- `Trade` computes `cost` from quantity and price

## Notable Outliers

These are intentional or semi-intentional deviations from the source
model template:

- `Agriculture` has a non-standard `label()` method and is missing some
  of the template polish found in newer source models
- `Cement` currently skips the `#[UsePolicy(...)]` attribute and the
  usual PHPDoc block
- `Grid` combines `#[ObservedBy(...)]` and `#[UsePolicy(...)]` on one
  line
- `Refinery` uses `#[UsePolicy(...)]` but does not register an observer
- `Furnace` still has legacy `Attribute`-based accessors alongside the
  newer `#[Cached]` property hooks

## Editing Rule

When touching a model, always check the nearby service, observer,
policy, factory, route tests, and any related PHPDoc blocks before
changing the code. If you are editing a source model, assume the
matching service and the `Catalog` / `Entry` PHPDoc lists may also need
an update.
