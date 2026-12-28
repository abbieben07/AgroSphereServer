# Project Agent Notes — CarbonRegistry Server

This directory holds project-specific notes for AI agents working on the
CarbonRegistry Server codebase. **Generic framework knowledge lives in
the sibling `skills/` directory** (Laravel best practices, Pest, Vue
patterns, etc.). Everything under `project/` is unique to this
codebase and was discovered by working in it.

## Layout

```
project/
├── README.md                # this file
├── architecture.md          # domain shape: Catalog → Entry → SourceModel
├── source-models.md         # how to add / refactor a source model
├── refactor-recipes.md      # bulk rename, trait ↔ class conversion
├── test-suite.md            # known failures, sqlite quirks
├── filename-conventions.md  # mismatches between project average and reality
└── cached-property-hooks.md # the #[Cached] pattern
```

If you only remember one thing: **read the sibling file first**, then
the relevant `project/<topic>.md` file, before touching code.

When you discover a repeatable project-specific pattern that is not
captured here yet, add a short note to the most relevant file in this
directory so the next agent does not have to rediscover it.

## UI Notes

- The shared source-model implementation and testing sequence is documented
  in `docs/SOURCE_MODEL_DEVELOPMENT.md`. Follow it with the nearest live
  sibling before adding or refactoring another source model.

- Generator detail pages are now split into dedicated widgets under
  `resources/widgets/generator/` for the overview, chart row, and
  emissions breakdown.
- Generator follows the same render rule as the other source models:
  `figure` for raw usage/capacity values, `metric` for CO<sub>2</sub>e
  and emissions, and `Turbine Engine` rather than the older gas
  turbine wording.
- Boiler capacity is an hourly tonnage figure (`t/hr`), not `kVA`;
  keep that unit on the create/update pages and in the single-page
  overview and breakdown tables.
- Kiln consumption follows the fuel unit (`GJ`, `L`, or `t`) and each
  matching `*_cap` value is hourly capacity in `GJ/hr`, `L/hr`, or
  `t/hr`. Kiln CO2e, greenhouse gases, and air pollutants use `ton`.
- Furnace follows the same fuel-specific convention: consumption uses
  `GJ`, `L`, or `t`, matching capacity uses `GJ/hr`, `L/hr`, or
  `t/hr`, and CO2e plus every emitted gas or pollutant uses `ton`.
- Combustor follows the same eight-row fuel structure as Furnace:
  natural gas uses `GJ`, liquid fuels use `L`, solid fuels use `t`,
  matching `*_cap` values use `GJ/hr`, `L/hr`, or `t/hr`, and CO2e
  plus all greenhouse gases and air pollutants use `ton`.
- Keep generator breakdown tables column-aligned and right-justified
  for numeric fields; the view should stay responsive on mobile
  without nesting blocks inside blocks.
- Shared surface styling now lives in `resources/scss/app.scss` via
  `surface-box`, `surface-box--muted`, `table-col-field`,
  `table-col-value`, and `table-flush-x`. Reuse those before adding
  new page-local card or table chrome.
- Display units are intentionally literal: `GJ` for energy, `L` for
  fuel volume, `t` for non-emission mass or throughput, `ton` for gas
  emissions, and `g` only for gram-level values. Avoid the metric
  formatter for already-labeled unit cells.
- Car is the lightest source-model UI reference so far: keep its
  create/update forms compact with a shared hint row, and render the
  single page with a muted overview surface plus aligned breakdown
  tables.
- Boat now follows the same low-noise pattern: explicit fuel rows on
  create/update, `L` for usage labels, and a single page composed from
  overview, chart, and breakdown widgets instead of one large view.
- Car now matches the same widget split as boat and generator: keep
  the single page as a composition surface and move the overview,
  chart, and breakdown markup into `resources/widgets/car/`.
- Burning now follows the same split too, with dedicated overview,
  chart, breakdown, and shared form-field widgets so the create and
  update pages stay compact.
- Cooking now follows the same source-model pattern as Burning, with
  explicit create/update fuel rows in the page itself, GJ/L/kg unit
  copy, and a thin single page composed from overview, chart, and
  breakdown widgets.
- Truck follows the fleet-source pattern with explicit create/update
  rows and dedicated overview, chart, and breakdown widgets. Fleet
  Size is a unitless count, fuel consumption is shown in `L`, and
  emissions and equivalents use `$render.metric(..., 'ton', 0)`.
- Machinery uses the same explicit four-row and widget split, but its
  unitless count label is `Equipment Count`. Fuel consumption stays in
  `L`, while CO₂e, greenhouse gases, and air pollutants render in `ton`.
- Flaring groups four gas streams explicitly, with gas amounts shown in
  `kg`, CO₂/CH₄/HC composition ratios in `%`, and all emissions in `ton`.
  Its single page uses dedicated overview, chart, and breakdown widgets.
- Water groups ten treatment pathways explicitly. Each `*_count` is a
  unitless Persons Served value, each paired quantity uses `ton`, and
  calculated emissions also use `ton` through the metric helper.
- Burning source amounts use `ton`, not `t`. Keep that wording on the
  burning create/update labels and on the single-page overview and
  breakdown tables.
- Grid uses two explicit electricity fields: consumption and supplied
  electricity. Keep their raw values in `kWh`, render those raw values
  with `$render.figure(...)`, and render CO2e plus gases and pollutants
  with `$render.metric(..., 'ton', 0)`.
- Cement and lime pairs raw fuel consumption in `GJ`, `L`, or `t`
  with matching `*_count` fields that the UI now treats as Total
  Capacity in `Fuel/hr`. Render both raw activity
  values with `$render.figure(...)`, and render CO2e plus gases and
  pollutants in `ton`.
- Solid Waste uses one raw amount and one ratio per disposal pathway:
  `Amount Received` is shown in `ton`, `Degradable Organic Carbon` is
  shown in `%`, and all calculated CO2e, greenhouse gases, and air
  pollutants render in `ton`. Its create and update forms should stay
  explicit instead of loop-rendered, and the single page should be
  split into overview, charts, and breakdown widgets.

## Top-level project facts

- Laravel 12 + Inertia v2 + Vue 3 + Pest 4 + Maizzle 5
- PHP 8.4 (property hooks, asymmetric visibility)
- Bun for frontend tooling
- Database: PostgreSQL in production, sqlite `:memory:` in tests
- See `AGENTS.md` (project root) and `CLAUDE.md` / `GEMINI.md` for
  agent-system-specific configuration
