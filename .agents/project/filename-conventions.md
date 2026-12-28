# Filename & Style Conventions

The project has a stated average (`AGENTS.md`) but the actual
filenames and small-style decisions diverge in a few known places.
When matching local style for an edit, **match the closest sibling
file, not the project average.**

## Stated Conventions (from `AGENTS.md`)

- Models live in `app/Models/`
- Vue pages live in `resources/pages/`
- Vue components live in `resources/vue/components/`,
  `resources/vue/templates/`, `resources/widgets/`
- Tests live in `tests/Feature/`, `tests/Browser/`, `tests/Unit/`

## Where the Real Files Diverge

### `app/Models/Cement.php`

- Omits the PHPDoc `@property` block that every other source model
  has
- Omits the `#[UsePolicy(CementPolicy::class)]` attribute
- This is likely a TODO, not deliberate. When editing Cement,
  consider restoring the doc block + UsePolicy attribute, but do
  not do it as a drive-by in an unrelated PR.

### `app/Models/Grid.php`

- Combines `#[ObservedBy(GridObserver::class),UsePolicy(GridPolicy::class)]`
  on a single line, while every other source model puts them on
  separate lines
- Match the file's local style on a per-edit basis

### `app/Models/Refinery.php`

- Only uses `#[UsePolicy(...)]` (no `#[ObservedBy(...)]`)

### `app/Models/Agriculture.php`

- The `use HasFactory;` and `use IsSource;` (now `use SourceModel;`)
  are on a single line (`use HasFactory; use SourceModel;`) on
  some files but on separate lines in others
- The `/** @use HasFactory<...> */` doc comment is missing in
  Agriculture and Refinery

### `app/Models/Boiler.php` and `app/Models/Burning.php`

- The HasFactory generic comment uses an escaped fully-qualified
  path: `/** @use HasFactory<\\Database\\Factories\\BurningFactory> */`
- This is probably a Pint side-effect from a name collision; the
  comment is functional either way

## Sibling File Mapping

When working on a model, the related files almost always live
sibling-by-sibling in these directories:

```
app/Models/Foo.php              ← the model
app/Services/FooService.php     ← static method holder
app/Observers/FooObserver.php   ← event listener (if present)
app/Policies/FooPolicy.php      ← auth policy
app/Http/Controllers/FooController.php
app/Http/Resources/FooResource.php
app/Http/Requests/Foo/CreateRequest.php
app/Http/Requests/Foo/UpdateRequest.php
resources/pages/foo/...
database/migrations/<ts>_create_foos_table.php
database/factories/FooFactory.php
tests/Feature/Foo/...
```

## Naming Oddities To Know

- `database/migrations/2025_09_07_101853_create_activities_table.php`
  — table is `activities` (plural) but the model is `Activity` —
  fine
- `Cement` is the only source model that doesn't follow the
  "rebuild-the-PHPDoc-when-adding-attributes" convention
- `SourceModel` is in `app/Traits/SourceModel.php` (not
  `app/Models/SourceModel.php`); a class form does not currently
  exist
- `Activity` uses snake_case computed property names for its display
  helpers (`description_html`), which matches the API payload and the
  Vue widget expectations
- Source model descriptions should generally mirror the labels in
  `resources/models/Catalog.ts` -> `SourceLabels`

## When to Match Style vs. Fix the Drift

- If you are editing an existing oddity and your change touches
  the surrounding code, **match local style** (don't add a
  PHPDoc block to Cement just because you opened the file).
- If you are writing a new file, **use the canonical template**
  in `source-models.md` (with the full PHPDoc + UsePolicy +
  ObservedBy).
- If you are doing a dedicated "consistency pass" PR, the items
  above are the known list to address.
