# Entry child source-model development and browser-testing guide

This note records the shared contracts for every source model that is a child of
`Entry`. Boat is the canonical implementation and browser-test reference, but
its fuel fields and emission domain are only Boat-specific examples. Every other
child model must be reviewed against its own live model, service, fields, units,
policy, Vue pages, and rendered output before its tests are implemented.

## Boat is the browser-test reference model for all Entry children

`tests/Browser/BoatTest.php` is the canonical source-model browser suite for this
repository. It is intentionally explicit. The other source-model suites must be
shaped like it, with only the model-specific names, fields, units, labels,
routes, policies, and rendered copy changed. Do not replace the structure with a
generic source-model test, dataset, shared role helper, or shortcut assertion.

The reference chain is:

```text
BoatTest.php
  -> Pages/Boat/CreatePage.php
  -> Pages/Boat/UpdatePage.php
  -> Pages/Boat/SinglePage.php
  -> Pages/Boat/GroupPage.php
  -> Vue pages/widgets and their TypeScript model
  -> BoatController, requests, policy, service, resource, factory, and routes
```

The browser test is not valid merely because a URL loads. It proves the rendered
page, the real form interaction, the persisted database values, authorization,
catalog locking, row-scoped DataTable actions, soft deletion, and the trashed
view. Every sibling source model must be traced through the same chain before its
test is written.

## Live Entry child inventory

The authoritative child list is the `HasOne` relationship list and PHPDoc in
`app/Models/Entry.php`. The current repository contains these 22 source models:

`Agriculture`, `Boat`, `Boiler`, `Burning`, `Car`, `Cement`, `Combustor`,
`Cooking`, `Effluent`, `Extinguisher`, `Flaring`, `Furnace`, `Gas`, `Generator`,
`Grid`, `Kiln`, `Machinery`, `Motorcycle`, `Refinery`, `Truck`, `Waste`, and
`Water`.

For each child, the implementation review must locate the matching model,
factory, observer, policy, service, resource, create/update requests,
controller, migration, PHP field enum, TypeScript model and policy, Vue
pages/widgets, page objects, browser suite, and relevant unit tests. The child
list is not inferred from a test directory or from the number of currently
passing suites; `Entry.php` and the live route/model files are the source of
truth.

## Complete source-model implementation map, using Boat as the reference

Every Entry child is distributed across these layers. The Boat paths show the
reference implementation that must be followed structurally:

| Layer | Boat implementation | Contract used by browser coverage |
| --- | --- | --- |
| Database | `database/migrations/2025_09_26_225735_create_boats_table.php` | Eight integer columns, `entry_id`, timestamps, and soft deletes |
| Model | `app/Models/Boat.php` | `SourceModel`, factory, observer, policy, description, cached calculations |
| Enum | `app/Enums/Boat/Field.php` | `natural_gas`, `diesel`, `petrol`, `lpg` |
| Factory/seeder | `database/factories/BoatFactory.php`, `database/seeders/BoatSeeder.php` | Valid one-Boat-per-Entry fixtures and seeded group rows |
| Service | `app/Services/BoatService.php` | Mutation, emission calculations, cache computation, deletion |
| Requests | `app/Http/Requests/Boat/CreateRequest.php`, `UpdateRequest.php` | Paired count/usage validation and Entry normalization |
| Controller | `app/Http/Controllers/BoatController.php` | Page responses, JSON mutation responses, DataTable/editor, gates |
| Resource | `app/Http/Resources/BoatResource.php` | Base resource data, eight fields, computed values, Entry |
| PHP policy | `app/Policies/BoatPolicy.php` | Authoritative backend role/company/editability rules |
| TypeScript model | `resources/models/Boat.ts` | Frontend field enum, labels, units, and resource shape |
| TypeScript policy | `resources/policies/BoatPolicy.ts` | Frontend action visibility policy |
| Pages | `resources/pages/boat/{Create,Update,Single,Group}.vue` | Form controls, overview, charts/breakdown, DataTable |
| Widgets | `resources/widgets/boat/{Charts,Breakdown,Overview}.vue` and `factor/BoatForm.vue` | Rendered domain sections and factor editing |
| Page objects | `tests/Browser/Pages/Boat/*.php` | Semantic browser interaction and exact rendered assertions |
| Browser suite | `tests/Browser/BoatTest.php` | Seven-role end-to-end authorization and CRUD matrix |

`SourceModel` is not just a marker. It supplies the Entry relationship, the
deep Catalog relationship, route URLs (`url.single` and `url.update`), activity
behavior, and cache-parent touching after save/delete. A sibling test must use
the model's real `url` values and real nested Catalog/Entry fixtures rather than
constructing parallel URLs or bypassing the source-model relationship.

## Per-source-model data contract, with Boat as the concrete example

Boat has four paired data rows. Other children may have a different number of
fields, field types, units, or calculation inputs; those values must come from
the child's live PHP and TypeScript contracts:

| Field | Count field | Label | Unit |
| --- | --- | --- | --- |
| `natural_gas` | `natural_gas_count` | Natural Gas | L |
| `diesel` | `diesel_count` | Diesel | L |
| `petrol` | `petrol_count` | Petrol | L |
| `lpg` | `lpg_count` | LPG | L |

The PHP enum and TypeScript enum must remain identical. The database migration,
resource, request rules, service assignments, Vue inputs, page-object component
selectors, factory values, and browser test payloads must use the same eight
names. The count and usage values are nullable/integer at validation time, but
the service persists omitted values as `0`.

The resource exposes the eight raw values plus:

- `emissions`: each fuel row mapped to greenhouse-gas and pollutant values;
- `emission`: totals grouped by gas/pollutant;
- `equivalents`: CO2e per fuel row;
- `equivalent`: total CO2e;
- the loaded `entry` and shared base resource data.

`BoatService` calculates emissions from the default `boat` factors. Each factor
is multiplied by usage and divided by `1000`. Total CO2e applies the current
GHG multipliers: carbon dioxide `1`, methane `28`, and nitrous oxide `265`.
These values are cached through `rememberComputation()`, so browser assertions
must check the formatted output produced by the Vue renderer, while unit tests
can check the metadata and widget output directly.

## Shared request, controller, and route contract

For Boat, create and update requests are deliberately symmetric. Each count is nullable,
integer, and required when its matching usage field is supplied. Each usage
field is nullable, integer, and required when its matching count is supplied.
The optional `entry` must exist and is converted to an `Entry` model in
`passedValidation()`.

The controller remains thin for every Entry child:

1. `createPage`, `singlePage`, and `updatePage` gate first and return the
   lowercase Inertia pages under `resources/pages/boat`.
2. `create` and `update` gate again, delegate all mutation to `BoatService`,
   load `entry.catalog.company` for the returned resource, and return JSON.
3. `groupPage` gates `viewAny`; `datatable` and `editor` delegate to the
   shared model DataTable/editor contract.
4. `destroy`, `restore`, and `delete` expose the soft-delete/restore flows used
   by the group page. The group DataTable action and the nested page mutation
   routes are separate route families.

Every Entry child has the same route families that tests must distinguish. Boat
provides these concrete names:

- page routes: `catalog.page.entry.boat.create`, `.single`, and `.update`;
- nested AJAX routes: `catalog.ajax.entry.boat.create`, `.single`, and `.update`;
- flat group routes registered by `Route::routes("boat", BoatController::class)`,
  including `boat.page.group` and `boat.ajax.table`.

The create page redirects back to the Entry page if that Entry already has a
Boat. The update page is gated by the backend policy, so a locked catalog must
be tested as a forbidden page as well as a page where ordinary-user buttons are
hidden.

## Authorization contract used by each child test matrix

There are two policy implementations, but only the PHP policy is a security
boundary. `app/Policies/Policy.php` grants ADMIN and MANAGER through `before()`.
The model-specific Boat policy gives the following reference behavior; each
other child must be checked rather than assumed to be identical:

| Role | Create | View single | Update/delete | Restore |
| --- | --- | --- | --- | --- |
| USER | Yes | Same company | Same company and editable Catalog | Same company |
| AUDITOR | No | Only assigned company auditor scope | No | No |
| REGULATOR | No | Yes | No | No |
| BROKER | No | No | No | No |
| DEVELOPER | No | No | No | No |
| MANAGER | Shared `before()` | Shared `before()` | Shared `before()` | Shared `before()` |
| ADMIN | Shared `before()` | Shared `before()` | Shared `before()` | Shared `before()` |

The TypeScript policy mirrors role visibility but does not replace backend
authorization. `Single.vue` additionally checks Catalog editability before
showing ordinary mutation controls; management users retain their controls via
the frontend gate's `before()` result. Tests must verify both visible controls
and direct forbidden navigation where the backend gate is expected to reject.

## Rendered Vue contract and child-specific UI

Boat's `Create.vue` and `Update.vue` render every field pair explicitly. Each row
has a count input and a matching fuel-use input, with selectors exactly equal to
the field names. The action button is `#action`; successful submission shows
`Boat Overview` after the page navigates to the single page.

Boat's `Single.vue` renders the overview directly and composes `Charts` and
`Breakdown`. The stable rendered contract includes:

- `Boat Overview`, `Fuel use recorded in L`, and the model description;
- Catalog and Entry titles/IDs plus Created, Updated, and Deleted metadata;
- `Total CO2e`, `Fuel Units`, `Fuel Table`, and `Boat counts and usage by fuel`;
- Fuel/Boats/Usage columns and the four labeled fuel rows;
- `Greenhouse Gases`, `Air Pollutants`, `CO2e Equivalents`, and
  `Boat Breakdown`;
- `@update` and `@delete` action controls only when the current role/catalog
  permits them.

The page uses `$render.figure()` for counts and litres and
`$render.metric(..., 'ton', 0)` for emissions and CO2e. Page-object assertions
must reproduce this formatting when checking values; raw database numbers are
not necessarily the text shown by the browser.

Boat's `Group.vue` renders a DataTable with ID, Catalog Title, Company, CO2e, and row
actions. It enables refresh and trashed buttons. Group assertions must scope
selectors to the row ID and then to `td.dt-col-id`, view/update/delete controls,
their hrefs, and their `data-id` attributes.

## Exact page-object responsibilities for every Entry child

All four page objects accept `PendingAwaitablePage` once in the
constructor. They store typed model state and component objects, then expose
semantic methods. The same shape is required for every sibling model.

- `CreatePage`: `setCatalog()`, `setEntry()`, `setData()`, `url()`, `setup()`,
  `assertPresent()`, and `assertSuccess()`; success types every explicit field,
  presses `#action`, and confirms the single-page result.
- `UpdatePage`: the same explicit field interaction, plus `setBoat()` and the
  nested update URL.
- `SinglePage`: `setCatalog()`, `setEntry()`, `setBoat()`, `url()`,
  `assertPresent()`, `assertUser()`, `assertAuditor()`, and `assertLocked()`.
  The canonical `assertPresent()` checks the rendered labels, selectors,
  values, units, and calculated metrics. Role methods build on that contract or
  explicitly verify the restricted controls.
- `GroupPage`: `url()`, `assertPresent()`, `assertSearch()`, `deleteFirst()`,
  and `assertTrashed()`. Deletion must open and confirm the real modal, return
  the deleted model, and allow the test to assert the database soft delete.

The Boat page objects contain a small existing `Field::collection()` loop for
repeating the four field assertions. That is part of the reference page-object
implementation. Do not use that as permission to redesign `BoatTest.php` into a
generic loop: the role describes, setup, payloads, page-object calls, database
assertions, and authorization cases remain explicit.

## Exact canonical browser-test role sequence

The suite seeds users, companies, and teams in a shared `beforeEach()`, then
has seven explicit describe blocks:

1. USER: create, update, single view, and submitted-catalog lock. Create/update
   use real page-object typing and database assertions; single view checks the
   user controls and exact update URL; locked catalogs hide controls and reject
   modification.
2. AUDITOR: create/update are forbidden; an assigned auditor can view the
   scoped company's Boat; another company's Boat returns not found.
3. BROKER: create, update, and single access are rejected.
4. DEVELOPER: create, update, and single access are rejected.
5. REGULATOR: create/update are forbidden, but single view is allowed.
6. MANAGER: create/update/single management flows plus the full group flow.
7. ADMIN: create/update/single management flows plus the full group flow.

The manager and admin group flow is not a text-only smoke test: it renders the
group page, checks headers and live rows, searches by ID, opens the delete
confirmation, verifies the row disappears and the database is soft-deleted,
then switches to trashed mode and verifies the restore control.

When implementing any other Entry child, first inspect its live policy and
rendered page to determine whether this exact role matrix applies. Then preserve
the Boat test
sequence and explicit page-object call order. Substitute only what the sibling
actually proves.

## Shared Entry-child domain shape

Every child is a catalog-entry source model:

```text
Catalog -> Entry -> Boat
```

The model uses `SourceModel`, `HasFactory`, `BoatPolicy`, and `BoatObserver`. `SourceModel` supplies the `entry` relationship, catalog traversal, route URLs, activity behavior, and parent-cache touching. A persisted Boat exposes `url.single` and `url.update` through its resource base data.

Fuel fields are defined in both `app/Enums/Boat/Field.php` and `resources/models/Boat.ts`:

- `natural_gas`
- `diesel`
- `petrol`
- `lpg`

Every fuel has a matching `{field}_count` value. Keep the field names, labels, and units synchronized between PHP and TypeScript.

## Computed values and emissions

`BoatService` owns the Boat emission calculations and the model exposes them through cached property hooks. Other children may calculate different values, but the same model-to-service cached-property boundary must be traced:

- `emissions`: per-fuel values for every GHG and pollutant
- `emission`: totals grouped by gas/pollutant across all fuels
- `equivalents`: CO2e per fuel
- `equivalent`: total CO2e

Calculations read the default Boat factors from `resources/json/factors.json`. Fuel usage is multiplied by the factor and divided by `1000`. CO2e then applies the current GHG multipliers: carbon dioxide `1`, methane `28`, and nitrous oxide `265`.

When adding or changing a source-model calculation, test the raw field values, per-field result, aggregate result, and the rendered metric units. Preserve `rememberComputation()` and the model cache invalidation behavior unless the cache contract is intentionally changed.

## Backend request flow for each child

`BoatController` is thin and delegates mutation to `BoatService`:

1. Page methods call the service gate and return the lowercase Inertia page path.
2. Create/update requests validate the paired fuel and count fields.
3. `passedValidation()` converts an optional `entry` ID to an `Entry` model.
4. `BoatService::create()` and `update()` normalize missing values to `0`, associate the Entry, and save the Boat.
5. JSON responses return a Boat resource with `entry.catalog.company` loaded where the frontend needs it.

The create/update validation contract is symmetric:

- each value is nullable and integer;
- a fuel value requires its count when the count is supplied;
- a count requires its fuel value when the fuel value is supplied;
- `entry` is optional but must exist when supplied.

Use the existing service signature when developing another source model:

```php
create(Model &$model, ?Entry $entry, Fluent $data): void
update(Model &$model, ?Entry $entry, Fluent $data): void
```

## Authorization contract details

There are two policy layers and they must be reviewed together:

- `app/Policies/BoatPolicy.php` is authoritative for backend requests.
- `resources/policies/BoatPolicy.ts` controls client-side visibility through the frontend gate.

The shared PHP `Policy::before()` grants `ADMIN` and `MANAGER` management access before the model-specific policy method. The Boat policy itself allows:

- USER: view/update/delete/restore only within the user company; update/delete also require an editable catalog.
- AUDITOR: view Boats belonging to one of the auditor's companies.
- REGULATOR: view Boats.
- BROKER and DEVELOPER: no Boat access through the model policy.
- management roles: granted by the shared `before()` hook.

The frontend `Gate` likewise grants ADMIN and MANAGER before evaluating the model policy. The Boat single page must still account for catalog editability when showing actions: ordinary users must not see update/delete controls for a locked catalog, while management users must retain their authorized controls. The current inline action wrapper in `resources/pages/boat/Single.vue` expresses that as:

```vue
v-if="boat.entry.catalog.is_editable || $auth.gate.before()"
```

Do not rely on frontend visibility for security; every mutating controller action must continue to call the backend service gate.

## Page and widget structure for each child

Boat route pages are under `resources/pages/boat`:

- `Create.vue` and `Update.vue` contain the form markup and submit behavior.
- `Single.vue` contains the main overview HTML directly: actions, metadata, dates, metrics, and the fuel table.
- `Group.vue` configures the DataTable and its action buttons.

The single page keeps only specialized sections as widgets:

- `widgets/boat/Charts.vue` builds the GHG, pollutant, and CO2e chart options.
- `widgets/boat/Breakdown.vue` renders the detailed emissions tables.

For future source models, keep most page-specific HTML in the route page. Extract a widget when it has substantial independent logic, a reusable contract, or a complex visualization—not merely to move ordinary markup out of the page.

## Browser page objects and coverage

Boat browser page objects receive the Pest `PendingAwaitablePage` in their constructor. Their assertions and interactions do not accept the browser repeatedly:

```php
$page = $this->visit($url);
$singlePage = new SinglePage($page);
$singlePage->setCatalog($catalog)->setEntry($entry)->setBoat($boat);
$singlePage->assertUser();
```

The current browser suite covers role groups for USER, AUDITOR, BROKER, DEVELOPER, REGULATOR, MANAGER, and ADMIN. It verifies:

- create and update forms submit paired fuel/count data;
- created/updated Boats can be viewed;
- authorized users see update/delete controls and correct URLs;
- auditors and regulators have read-only or scoped access as appropriate;
- unauthorized roles receive forbidden responses for restricted pages;
- locked catalogs hide ordinary-user mutation controls;
- the group page renders row-scoped actions, searches by Boat ID, soft-deletes a row, and restores it from the trashed view.

Always scope DataTable assertions to the row and the ID cell. A row contains other numeric/title values, so this is unsafe:

```php
$page->assertSeeIn($row, (string) $boat->id);
```

Prefer:

```php
$page->assertSeeIn("{$row} td.dt-col-id", (string) $boat->id);
```

The same rule applies to trashed rows. Search assertions should interact with `.dt-search input` and the search button, then assert the expected row's ID cell.

## Frontend/unit coverage

`tests/Unit/models/Boat.test.ts` protects the shared fuel metadata. `tests/Unit/widgets/boat/Breakdown.test.ts` protects metric-formatted emissions output. The legacy `Overview` widget test remains useful as a rendering fixture, but the live single page now owns the overview markup directly.

When changing a page's visible labels, update both the page-object assertions and the relevant unit/browser fixture. When changing a resource shape, update the TypeScript model and the page/widget test data together.

## Files to inspect before extending a child or adding coverage

- [Boat.php](../app/Models/Boat.php)
- [BoatService.php](../app/Services/BoatService.php)
- [BoatController.php](../app/Http/Controllers/BoatController.php)
- [BoatPolicy.php](../app/Policies/BoatPolicy.php)
- [BoatPolicy.ts](../resources/policies/BoatPolicy.ts)
- [BoatResource.php](../app/Http/Resources/BoatResource.php)
- [Single.vue](../resources/pages/boat/Single.vue)
- [Group.vue](../resources/pages/boat/Group.vue)
- [BoatTest.php](../tests/Browser/BoatTest.php)
- [Boat page objects](../tests/Browser/Pages/Boat)

After changes, run the focused browser test, the relevant Vitest files, Pint for PHP changes, and a frontend build when Vue or resource contracts change. Browser failures caused by Playwright installation, fixed test ports, or unavailable external telemetry should be reported separately from application assertion failures.
