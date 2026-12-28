# Codex Project Findings

This note captures practical conventions extracted from AGENTS.md for faster onboarding and safer edits.

## Stack and Tooling

- Laravel 12 backend
- Inertia v2 + Vue 3 frontend
- Pest 4 for backend tests
- Maizzle 5 for email templates
- Bun for frontend tooling and Playwright commands

## Backend Patterns

- Keep controllers thin and service-driven.
- Put business logic in services; services often mutate models by reference.
- Common page method names: `groupPage`, `createPage`, `singlePage`, `updatePage`.
- Inertia responses use lowercase resource paths (for example `inertia("water/Create")`).
- Eager load relationships before serializing and use `->toResource()` where applicable.
- Source-style model structure generally follows: Catalog -> Entry -> SourceModel.

## Frontend Patterns

- Inertia pages live in `resources/pages`.
- Reusable UI code lives in:
    - `resources/vue/components`
    - `resources/vue/templates`
    - `resources/widgets`
- Prefer existing class-style Vue patterns (`vue-facing-decorator` + `toNative(...)`).
- Follow nearby component structure and Bootstrap utility usage already present in the screen being edited.

## Mail and Maizzle Workflow

- Mail changes are usually cross-cutting: events, listeners, notifications, mailables, and templates.
- Keep both template trees in sync:
    - source: `mail/templates/...`
    - deployed Blade: `resources/views/mail/...`
- Register every new mailable in `routes/mailbook.php`.

## Testing Patterns

- Pest is the primary PHP test framework.
- Feature tests: `tests/Feature`
- Browser tests: `tests/Browser`
- Frontend unit tests: `tests/Unit/**/*.test.ts`
- Browser page objects should use `PendingAwaitablePage` patterns from existing files.

## Practical Pitfalls

- Do not assume default Laravel directory/layout conventions; verify against this codebase first.
- Avoid relying on `docs/CODING_EXAMPLES.md` for Vue structure; prioritize current sibling files.
- Mail work is not complete until the event/listener/notification/mailable chain and both template trees are aligned.

## Recommended First References

- `app/Http/Controllers/WaterController.php`
- `app/Services/WaterService.php`
- `app/Http/Requests/Water/CreateRequest.php`
- `app/Models/Water.php`
- `resources/pages/water/Create.vue`
- `resources/vue/layouts/App/SidebarLeft.vue`
- `tests/Pest.php`
- `tests/Browser/Pages/Grid/CreatePage.php`
