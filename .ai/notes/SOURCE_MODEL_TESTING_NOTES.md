# Source-model browser testing notes

## Agriculture baseline

Agriculture is the current reference pattern for source-model browser coverage.
Its test owns four workflows: create, update, single, and group. Create and
update use `setup()`, `assertPresent()`, and `assertSuccess()` page-object
phases. The page object owns selectors and browser interaction; the test owns
factories, authentication, database assertions, and model refreshes.

The useful assertion layers are:

- Initial page: assert the application shell, page heading, all expected form
  controls, and the normal action state.
- Create/update success: enter every persisted input, submit, and wait for a
  rendered post-submit page before checking the database.
- Database effect: assert the saved model by its known identity and include the
  `entry_id` relation when it is part of the contract. Avoid querying a global
  `latest()` row when the entry identifies the expected record.
- Single page: assert the model identity, catalog and entry context, action
  controls, dates, summary, table headings, table rows, and computed emissions.
  Computed values must use the same display convention as the Vue renderer.
- Group page: assert the page heading and that the table renders rows for the
  seeded records; add a row identity assertion where the page exposes one.

## Critical findings and constraints

- Browser tests use `DatabaseMigrations`, while the browser request runs in a
  separate process. Database assertions must follow a browser-visible success
  signal; a click alone is not proof that an Axios request has completed.
- `assertSee()` and route/page assertions are the project-compatible waiting
  mechanism. `waitForEvent("finish")` is not an Inertia lifecycle wait.
- Every page object should initialize reusable components in `setup()` rather
  than constructing them inside an interaction method.
- `assertPresent()` must not mutate form state. Typing, clicking, and resulting
  page assertions belong in named scenario methods such as `assertSuccess()`.
- Random values are useful for persistence coverage but can make computed
  display assertions ambiguous, especially when several metrics round to zero.
  Prefer deterministic values when checking exact rendered metrics.
- Database assertions should be scoped by the created model id or entry id;
  `Model::latest()->first()` can select an unrelated record.
- Single-page assertions should not duplicate frontend formatting algorithms
  casually. A PHP formatter can disagree with `$render.metric()` on spacing,
  precision, or unit prefixes.
- The test runtime currently has an environmental limitation: Playwright can
  fail with `PortNotFoundException` when no test server port is available.
  This must be reported separately from an application assertion failure.
- Existing browser tests commonly combine setup, presence checks, input, and
  submit in one `assert()` method. That is the legacy pattern to replace one
  source model at a time, not a reason to introduce a shared bulk abstraction.

## Source-model register

There are 22 models using `SourceModel`:

1. Agriculture — baseline currently reorganized.
2. Boat — next model; browser coverage exists and has the same fuel/count shape.
3. Boiler — existing browser coverage; legacy page-object pattern.
4. Burning — existing browser coverage; legacy page-object pattern.
5. Car — existing browser coverage; legacy page-object pattern.
6. Cement — existing browser coverage; legacy page-object pattern.
7. Combustor — existing browser coverage; legacy page-object pattern.
8. Cooking — existing browser coverage; legacy page-object pattern.
9. Effluent — dedicated Boat-style browser coverage.
10. Extinguisher — existing browser coverage; legacy page-object pattern.
11. Flaring — existing browser coverage; legacy page-object pattern.
12. Furnace — existing browser coverage; legacy page-object pattern.
13. Gas — existing browser coverage; legacy page-object pattern.
14. Generator — existing browser coverage; legacy page-object pattern.
15. Grid — existing browser coverage; legacy page-object pattern.
16. Kiln — existing browser coverage; legacy page-object pattern.
17. Machinery — existing browser coverage; legacy page-object pattern.
18. Motorcycle — dedicated Boat-style browser coverage.
19. Refinery — dedicated Boat-style browser coverage.
20. Truck — existing browser coverage; legacy page-object pattern.
21. Waste — existing browser coverage; legacy page-object pattern.
22. Water — dedicated Boat-style browser coverage.

The final register should be corrected if a later repository search discovers a
test outside `tests/Browser` or a model that no longer uses `SourceModel`.
Work proceeds in register order, one model per change and verification cycle.

## Vue-first review rule

Before changing a model's page object, inspect its live Vue route page and all
widgets it composes:

- Create and update pages define the visible heading, field ids, field labels,
  validation pairing, action state, and the success navigation contract.
- The single page and overview widget define identity, context, dates, summary,
  units, table headings, and action selectors.
- Charts and breakdown widgets define the exact section headings and whether
  values use `$render.figure()` or `$render.metric()`.
- TypeScript model fields and enum labels provide the field ordering and display
  names, but the Vue templates remain the authority for rendered text.

For Boat, this review corrected stale assertions: the live UI says `Boat
Overview`, `Fuel Units`, `Fuel Table`, `Boat counts and usage by fuel`, and
`Boat Breakdown`; it does not render `Boat Details` or `Boats Breakdown`.
