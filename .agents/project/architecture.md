# Domain Architecture

## The `Catalog → Entry → SourceModel` Shape

The application models emissions reporting in a 3-tier hierarchy:

```
Catalog  ──< Entry  ──< SourceModel
   │          │              │
   │          │              └─ the 20 emission-source types
   │          └─ one facility, one reporting period
   └─ one company, one reporting year (or quarter)
```

### `Catalog`

- One row per (company, year, auditor) reporting bundle
- Has many `Entry` rows, each in a `Facility`
- Belongs to `Company`, optionally `Auditor`
- Has money, status workflow (draft → submitted → approved → completed)
- See `app/Models/Catalog.php` for the canonical example

### `Entry`

- One row per (Catalog, Facility) pair
- Has one of every `SourceModel` type via a 1:1 `HasOne` relationship
- Routes are nested: `catalog.page.entry.{action}`
- See `app/Models/Entry.php` — the file that wires every source model

### `SourceModel` (20 concrete classes)

Each one is a carbon-emitting asset class:
Agriculture, Boat, Boiler, Burning, Car, Cement, Combustor, Cooking,
Extinguisher, Flaring, Furnace, Gas, Generator, Grid, Kiln, Machinery,
Refinery, Truck, Waste, Water.

They share the `App\Traits\SourceModel` trait and a uniform set of
cached computed properties (`emission`, `emissions`, `equivalent`,
`equivalents`).

## Service Layer Convention

Each source model has a matching `App\Services\{Name}Service` that
exposes at least:

```php
class FooService
{
    public static function getEmission(Foo $foo): BaseCollection;
    public static function getEmissions(Foo $foo): BaseCollection;
    public static function getEquivalent(Foo $foo): int;
    public static function getEquivalents(Foo $foo): BaseCollection;
}
```

Static dispatch is used everywhere. Tests stub these methods directly.

## Activity Log Pattern

`Activity` is a separate audit-log model, not a source model.

- The model uses `BaseModel`, `HasRoutes`, and `Searchable`
- Activity rows are written through `ActivityObserver` and
  `ActivityService`
- `description` and `description_html` are cached computed
  properties that render the human-readable audit message in plain
  text and clickable HTML form
- `ActivityResource` exposes `action`, `old`, `new`, `description`,
  `description_html`, `user`, and `activitable`
- `ActivityCollection` wraps paginated activity data with `data` and
  `meta`
- The Vue UI is split between `resources/pages/activity/Group.vue`,
  `resources/pages/activity/Single.vue`, and
  `resources/widgets/activity/ActivityItem.vue`
- `ActivityItem.vue` renders `description_html ?? description` and
  maps `action` values to badge colors, so new actions should be
  added there at the same time as the PHP enum and model description

## URL Convention

Source URLs follow the route pattern
`catalog.page.entry.{model}.{action}` where `{model}` is the
lower-cased short class name (the `$model` property hook on
`SourceModel`).

- `catalog.page.entry.{model}.single` — view page
- `catalog.page.entry.{model}.update` — edit page
- `catalog.page.entry.single` / `.update` — on Entry itself
- `{$this->model}.page.single` / `.update` / `.ajax.delete` /
  `.ajax.destroy` — flat, used by `HasRoutes` on non-Entry models

## Why Trait, Not Abstract Class

`AGENTS.md` mentions the `Catalog → Entry → SourceModel` shape but
`SourceModel` is currently a **trait** (`App\Traits\SourceModel.php`),
not an abstract class. Keeping it as a trait is the lower-friction
form: each source model still does its own `extends Model` and
`use HasFactory;`. Converting to an `abstract class` would require
removing the per-class `HasFactory` and bundling it into the parent.

If you are asked to convert it to a class, see
`refactor-recipes.md#trait-to-abstract-class`.
