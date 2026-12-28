# Source-model development guide

This is the shared implementation and testing contract established while
developing Agriculture, Boat, Car, Boiler, Burning, Cement, and Combustor. It is intentionally procedural so the
next source model can be implemented by following the same sequence and then
substituting only its live fields, units, service calculations, and policy
rules.

## 1. Start with the source-model contract

Every source model belongs to the same reporting graph:

```text
Catalog -> Entry -> SourceModel
```

Before changing a model, inspect the complete sibling chain:

- model, factory, observer, policy, and matching service;
- create/update requests and controller page/JSON methods;
- `Entry` and `Catalog` relationships and PHPDoc;
- PHP and TypeScript field enums/models/policies;
- create, update, single, and group Vue pages;
- widgets and their unit tests;
- browser page objects and the corresponding browser test.

Do not assume source models share the same units. Agriculture, Boat, Car,
Boiler, Burning, Cement, and Combustor all have different visible concepts even when their
service and route shape is similar. Use the live `resources/models/Catalog.ts` label and the model's
field enum as the source of truth.

## 2. Backend sequence

Keep the controller thin and put mutation in the matching service:

1. The page method calls the service gate and returns the lowercase Inertia
   page path.
2. The create/update request validates all paired fields and converts an
   optional `entry` ID to an `Entry` model in `passedValidation()`.
3. The service uses `create(Model &$model, ?Entry $entry, Fluent $data)` and
   the same signature for `update()`.
4. The service normalizes missing numeric values, associates the Entry, and
   saves the model.
5. JSON responses eager-load the relationships required by the resource and
   Vue action URLs.

The model keeps the `SourceModel` trait, `HasFactory`, observer, policy,
human-readable description, and four cached computed properties:
`emission`, `emissions`, `equivalent`, and `equivalents`. The matching service
owns all four calculations and should preserve `rememberComputation()`.

Review PHP and TypeScript policies together. Backend gates are authoritative;
frontend gates only control visibility. For ordinary company users,
update/delete must also require `catalog->isEditable()`. Submitted-catalog
browser coverage must verify both hidden actions and a forbidden update page.
Management roles may bypass through the shared policy `before()` hook, so keep
that distinction explicit in tests. Permanent-delete controls are not
universal: assert them only when the live policy and DataTable expose them.

## 3. Vue page and widget boundary

Create and update pages keep their form HTML explicit and inline. They should
show every field pair directly, use the project form components, and submit
through the existing Axios/Inertia flow. Small widgets are appropriate for
complex reusable logic such as charts or detailed emission tables.

The single page is a thin composition surface. Agriculture and Boat keep their
main overview HTML directly on the route page; Car, Boiler, Burning, and Cement retain
the established overview widget while their existing widget contracts are
being migrated. Combustor follows the Boiler fuel-row contract with a dedicated
breakdown widget. Keep only complex independent sections in widgets:

- overview metadata, actions, dates, metrics, and primary data table: inline
  on the single page when the model follows the Boat/Agriculture pattern;
- GHG, pollutant, and CO2e charts: `Charts.vue`;
- aligned emission tables: `Breakdown.vue`.

Use `$render.figure(...)` for plain counts, activity, capacity, and usage.
Use `$render.metric(..., 'ton', 0)` for CO2e, greenhouse gases, and
pollutants. Append literal units in the template and preserve the model's
domain unit (`L`, `GJ`, `kWh`, `%`, `kg`, `t/hr`, or `ton`). Do not replace a
model's explicit field rows with a generic loop when the sibling pattern keeps
those rows understandable and testable.

## 4. Browser page-object sequence

Every browser page object receives its `PendingAwaitablePage` once in the
constructor. It stores component objects in `setup()` and exposes semantic
methods; methods do not accept the browser repeatedly.

```php
$page = $this->visit($url);
$singlePage = new SinglePage($page);
$singlePage->setCatalog($catalog)->setEntry($entry)->setBoat($boat);
$singlePage->assertUser();
```

Do not add model-specific helpers such as `agricultureSinglePage()` that hide
this sequence. The explicit setup makes each test readable and keeps the
Agriculture and Boat implementations interchangeable.

The standard page-object split is:

- `CreatePage`: constructor, `setup()`, `assertPresent()`, `assertSuccess()`;
- `UpdatePage`: the same, plus the source model setter and update URL;
- `SinglePage`: `assertPresent()`, role-specific action assertions,
  `assertAuditor()`, and `assertLocked()`;
- `GroupPage`: `assertPresent()`, `assertSearch()`, `deleteFirst()`, and
  `assertTrashed()`.

Single-page assertions must come from the rendered Vue labels, values, and
units. Reproduce the frontend formatter when SI prefixes are visible; raw PHP
values are not necessarily the text rendered by `$render.metric()`.

## 5. Browser test sequence

Follow the BoatTest sequence for each applicable role:

- company user: create, update, single view, and submitted-catalog lock;
- auditor: forbidden create/update, permitted scoped single view;
- broker/developer/regulator: test the actual policy contract, not an assumed
  role matrix;
- manager/admin: create/update/single management access and group coverage;
- group page: assert headers and action URLs, search by ID, open the delete
  confirmation, verify soft deletion, then open trashed mode and verify the
  restore control.

DataTable assertions must be scoped to both the row and ID cell:

```php
$row = "[id=\"{$model->id}\"]";
$page->assertSeeIn("{$row} td.dt-col-id", (string) $model->id);
```

The row also needs scoped view/update/delete/permanent-delete assertions,
including exact hrefs and `data-id` values. Search must interact with
`.dt-search input` and its button, then assert the matching row's ID cell.
Never assert the model ID against the whole row: catalog titles and other
numeric values can trigger strict-mode collisions.

## 6. Verification checklist

After each source-model rollout:

1. run PHP syntax checks and Pint for changed PHP;
2. run the model's browser test file;
3. run the related Vue unit tests and frontend type/build checks when the page
   or resource contract changed;
4. run `git diff --check`;
5. review the path-scoped diff for accidental helper abstractions, missing
   policy parity, stale labels, or widget extraction that moved ordinary HTML
   out of the page.

The next model should be implemented from this checklist and its nearest live
sibling, not by bulk-copying Boat's domain fields or policy decisions.
