# Application understanding and documentation entry point

Recorded at the owner's request on 29 November 2026.

## Owner-confirmed purpose and working preference

CarbonRegistry is a greenhouse gas registry where activity data is collected, emission reduction projects are registered and carbon credits are traded. The owner requested a deep model-first understanding of the application, architecture, coding patterns and paradigms, saved for future agents and a later documentation project. Prefer detailed code-grounded domain documentation over quick summaries. Continue outward from models into services, requests, resources, controllers, policies/scopes, Vue and tests.

The owner explicitly clarified that the documentation must also enable other software developers to understand this project. Write for developer onboarding and ongoing contribution, not only agent recall: explain domain vocabulary, architectural relationships, established patterns, concrete feature traces, extension points and validation. Readers should not need the original author or conversation history. Distinguish contributing software developers from the registry's Developer organizations.

## Read first

Start with `docs/README.md`, then `docs/models/README.md` and the relevant domain chapter. `docs/reference/README.md` explains source evidence, limitations and unresolved discrepancies. `docs/reference/MODEL_CATALOG.md`, `SOURCE_MATRIX.md`, `SCHEMA_DECLARATIONS.md`, `CODE_INDEX.md` and `FILE_INDEX.md` provide navigation.

## Current facts to retain and revalidate

- Main reporting graph: Company → Catalog → Entry → 22 source types; Facility identifies the reporting location. SourceModel is a trait.
- Current Source enum includes Effluent and Motorcycle; older 20-source notes are incomplete.
- Active project graph: Project → Site/Partner/Methodology/Authorization, with Company and Developer. Current evidence names are PDD/POA (`pdd`, `poa`). Retired ERP models from older notes are not current architecture.
- Credit is a movement ledger; Transaction is payment money; Sale/Offer/Trade coordinate marketplace settlement. Current project-to-credit issuance is not established by the traced implementation.
- Explicit by-reference service mutation, per-field assignments, cached PHP property hooks, named page/ajax routes, JsonResources and class-style Vue/toNative are established paradigms.
- Current manifests/lock metadata differ from older instructions: Laravel 13/Inertia 3/Pest 5/Maizzle 6. Check live checkout before applying version guidance.
- Source calculations include unit/formula and aggregation exceptions. Project editability/test expectations and some endpoint gates differ. See reference findings before assuming intended rules are enforced.
- Preserve explicit policy formats, the existing UI, separate role/action browser tests and deterministic submitted data. Read user PHP/Vue preferences before code changes.

## Review boundary

The documentation combines structural scans of application-owned source with close reading of central domain workflows and representative frontend/tests. It is not a line-by-line manual audit of every asset/dependency or a production verification. No application tests/builds, database actions or deployments were run for the documentation task. Existing unrelated worktree edits were preserved.
