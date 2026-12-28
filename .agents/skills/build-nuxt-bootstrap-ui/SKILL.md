---
name: build-nuxt-bootstrap-ui
description: Build, redesign, or review data-driven Nuxt 3 or Nuxt 4 interfaces with the user's preferred Bootstrap-style workflow. Use for Nuxt dashboards, admin areas, CRUD pages, forms, onboarding flows, profile/detail screens, tables, navigation, shared Vue components, responsive layout work, or UI polish where existing project components and behavior must be preserved.
---

# Build Nuxt Bootstrap UI

Create practical, polished Nuxt interfaces by learning the target project before designing. Preserve its architecture and contracts, reuse its visual system, and make the result responsive, data-driven, and easy to refine.

## Review the project first

1. Read the nearest repository instructions and inspect `package.json`, `nuxt.config.ts`, the application source directory, global styles, layouts, shared components, and representative sibling pages.
2. Determine whether the project uses Nuxt 3 or Nuxt 4 structure, Bootstrap or another UI system, Composition API, Options API, or class-style Vue. Preserve the established architecture; do not migrate component style during a UI task.
3. Inspect the real TypeScript types, API responses, server routes, permissions, navigation, validation, and tests that drive the surface.
4. Check the worktree before editing. Preserve unrelated user changes and keep the diff scoped to the requested feature.
5. Identify the nearest complete implementation and follow its naming, data flow, loading behavior, and component contracts.

Do not add Bootstrap, a component library, or another dependency unless the user approves it. If Bootstrap is absent, translate these layout principles into the project's existing primitives and tokens.

## Establish component boundaries

Create a brief component map for non-trivial work:

- Keep `pages/` route components thin: fetch or receive data, enforce page metadata, and compose the feature.
- Put a shared create/update form in one feature component when the fields and actions substantially overlap.
- Split a dense detail screen into focused overview, metrics, activity, or action widgets when those sections have independent responsibilities.
- Keep a focused adjustment inside an existing shared component when extraction would only add indirection.
- Use explicit typed props, events, and models. Keep source state minimal and derive display state.

Prefer the target project's existing `components/`, `composables/`, `utils/`, and feature-folder conventions. Do not create a parallel architecture.

## Apply the visual language

Use the existing design system first. When Bootstrap is present, favor its grid, utilities, cards or blocks, badges, alerts, buttons, dropdowns, responsive tables, and spacing before adding scoped CSS.

Build hierarchy with composition rather than decoration:

- Use a clear page title, short supporting copy, and visible primary action.
- Use a reusable block or card shell with distinct header, actions, body, and optional footer regions.
- Group related fields or facts in bordered surface panels with concise headings and helper text.
- Use muted uppercase eyebrow labels, strong values, restrained badges, and the project's primary color for important workflow state.
- Use icons to aid scanning, mark decorative icons with `aria-hidden`, and keep text labels or accessible names for actions.
- Keep secondary metrics inside the main metric set unless they genuinely deserve a standalone callout.
- Use real domain data. Never invent dashboard metrics, statuses, amounts, precision, or workflow claims to make a page look complete.
- Keep units and labels semantically correct; do not apply one formatter or suffix to unrelated measurements.

Keep custom CSS small, scoped, and token-based. Prefer a few reusable surface styles over page-specific ornamentation.

## Make layouts narrow and mobile-safe

Start full-width on phones, stack content naturally, and constrain it progressively on larger screens.

For Bootstrap projects, use patterns such as:

- Standard form or onboarding surface: `col-12 col-lg-10 offset-lg-1 col-xl-8 offset-xl-2`
- Tighter account or verification surface: `col-12 col-md-10 offset-md-1 col-lg-8 offset-lg-2 col-xl-6 offset-xl-3`
- Rich detail surface: `col-12 col-xl-10 offset-xl-1`

Treat these as starting points, not rigid prescriptions. Match nearby components and tighten the outer wrapper first when a page feels too wide. Do not rewrite the inner form or widget structure for a width-only request.

Use the project's row and column wrappers when they exist. Ensure paired panels stack on small screens, action groups wrap, tables scroll or adapt, long text truncates safely, and dropdown menus have bounded height and width.

## Use proven page compositions

### Create and update forms

- Keep the route page responsible for data and submission orchestration.
- Reuse one typed feature form for create and update modes.
- Put contextual guidance or a short process summary beside the form on large screens and above it on small screens.
- Group fields into meaningful sections instead of presenting one undifferentiated form.
- Keep the primary submit action obvious and show normal, pending, success, validation, and failure states.
- Preserve payload shapes, optional fields, redirects, permissions, and existing side effects.

### Detail and profile pages

- Lead with identity, status badges, and the actions users already rely on.
- Use an asymmetric overview when useful: identity or media on one side, structured facts and timestamps on the other.
- Link related records and contact fields where appropriate.
- Render maps, media, and optional data defensively with useful empty states.
- Move dense reusable sections into widgets while leaving the page as a clear composition surface.

### Dashboards

- Use actual API data and permissions to decide which widgets appear.
- Put summary cards before charts and detailed tables when that matches the task flow.
- Use consistent metric cards, meaningful chart labels, correct units, and honest zero or empty states.
- Avoid mock data in production pages and avoid emphasizing a secondary metric merely to fill space.

### Tables and registries

- Keep search, scope, page length, export, pagination, and actions in one responsive toolbar.
- Use a bounded scrollable dropdown for long scope or filter lists; show the active selection.
- Preserve server query parameters, row identifiers, action selectors, routes, and authorization checks.
- Provide explicit loading, empty, no-results, error, and retry feedback.
- Keep row actions compact, labeled for assistive technology, and visually consistent.

## Use Nuxt-native behavior

- Use the target project's source layout. Nuxt 4 commonly places UI under `app/`; Nuxt 3 projects may use root-level `pages`, `components`, and `layouts`.
- Use `NuxtLink` for internal links and `navigateTo` for programmatic navigation.
- Use `useFetch` for straightforward SSR-safe initial requests and `useAsyncData` for custom or combined async work. Give reusable async-data wrappers stable keys.
- Use `$fetch` for event-driven mutations such as form submissions, then refresh the relevant data deliberately.
- Render the returned `status`, `error`, and empty-data states. Provide skeletons for lazy or visibly deferred content.
- Keep browser-only libraries behind appropriate client boundaries, but do not make an entire page client-only without need.
- Keep secrets and privileged operations in server routes or private runtime configuration.

## Preserve the complete contract

Before finishing, compare the previous and new surface and verify that the redesign retains:

- all visible workflow actions and authorization rules;
- routes, links, redirects, and navigation behavior;
- request payloads, validation errors, optional fields, and API response assumptions;
- loading, disabled, success, empty, failure, and destructive-confirmation states;
- real domain values, status meaning, units, money precision, and date formatting;
- keyboard access, focus behavior, labels, semantic headings, contrast, and responsive behavior.

## Verify proportionately

1. Add or update focused component tests for changed behavior and stable layout contracts.
2. Exercise happy, validation, error, empty, permission, and unusual-data paths relevant to the change.
3. Run the repository's focused test, lint, type-check, and formatting commands. Use Bun when the project uses Bun.
4. Run `git diff --check` and the Nuxt production build.
5. When a browser is available, inspect the completed page at phone and desktop widths and check console errors, overflow, stacking, focus, and async feedback.
6. Treat unrelated pre-existing warnings as separate issues, but report them accurately.

Do not run broad formatting over unrelated dirty files. Do not call a UI change complete only because it builds; verify the behavior and the rendered surface in proportion to its risk.
