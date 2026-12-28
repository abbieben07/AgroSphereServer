# User testing preferences

This note records the user's requested conventions for CarbonRegistry browser tests and page objects.

## Ongoing feedback rule

- Whenever the user introduces a new pattern, preference, correction, or workflow choice, record it immediately in `.ai/notes/` and apply it to subsequent work.
- Treat newly recorded user feedback as project guidance alongside the existing conventions; do not rely on chat history alone.

## Structure

- Follow the structure of the user's existing Pest browser tests and use nearby live tests as the source of truth.
- Keep each model organized with separate page objects under `tests/Browser/Pages/{Model}/`:
  - `GroupPage.php`
  - `CreatePage.php`
  - `UpdatePage.php`
  - `SinglePage.php`
- Keep role and action coverage explicit and independently named so failures are easy to locate. Do not replace the matrix with combined shortcuts, opaque loops, or generic abstractions.
- Keep create authorization, update authorization, and single-page access as separate Pest tests; do not merge those checks into one test.
- For Sector and Segment taxonomy pages, cover admin and manager create, update, single view, and group view separately. Cover regulator, user, developer, auditor, and broker denial separately for each page/action.

## Page-object implementation

- Set up page components explicitly in a `setup()` method called by the page-object constructor.
- Use the project's existing components, including `InputFieldComponent`, `SelectFieldComponent`, and `ButtonComponent`.
- Assert component presence, labels, initial values, selected values, button labels, and enabled state before submitting forms.
- Keep `assertSuccess()` responsible for filling through the configured components, submitting through the configured button, and waiting for a distinctive post-submit rendered state.
- Keep `assertDenied()` small and explicit, asserting the rendered `403` page.

## Single-page assertions

- Assert the rendered page identity and overview heading.
- Assert model-specific metadata, labels, values, status, lifecycle sections, action controls, relationship summaries, and datatable presence.
- Assert conditional content according to the fixture, such as the active status, sector relationship, fee-empty state, and formatted threshold.
- Prefer assertions that describe what the user sees over implementation-only selectors.

## Test data and readability

- Use static, deterministic values for submitted test `$data`; do not use Faker to construct form payloads.
- Factories may still be used for unrelated fixture setup when the test does not submit that fixture as form data.
- Keep PHP files properly indented and expanded for debugging. Avoid compressed one-line closures, one-line tests, and long unreadable arrays or assertions.
- Run Pint, PHP lint, and `git diff --check` after test edits.

## Project notes

- Keep this guidance and future feedback organized in `.ai/notes/`.
- Preserve unrelated dirty-worktree changes.
- Browser execution is separate runtime evidence from static checks; report infrastructure failures such as `PortNotFoundException` separately from assertion failures.
- When `public/hot` points to an unavailable Vite endpoint, browser tests may execute stale Vue assets; distinguish that frontend runtime condition from PHP/test failures and do not manage the hot file or Vite process unless explicitly requested.

## Functional-proof rule

- Do not optimize tests only to make them pass. Verify that the underlying page, route, authorization, validation, service, persistence, and browser interaction behave as the feature is intended to work.
- Treat browser assertions as evidence of user-visible behavior, not as substitutes for fixing broken application functionality.
- Investigate and report JavaScript console errors surfaced during browser tests, even when the test assertions pass.
- For creation flows that dispatch domain events, test the complete chain in the browser test: assert event dispatch and listener registration, invoke the listener explicitly when events are faked, assert the notification payload, and assert the queued mailable's model and payload.
- For account actions such as suspend and resume, keep separate admin and manager tests, interact with the rendered action button, wait for the updated status text, verify persistence, and cover each corresponding event, listener, notification, and queued mail.

## Company form pattern

- Company browser tests use static company, user, sector, segment, location, and document data; exercise every visible create/update component and verify persisted company fields and uploaded media.
- Company document fields are submitted through the FilePond upload path and normalized into the request's `document` payload; required CAC validation must remain enforced by both the page and the request.
- Company authorization coverage distinguishes management from read-only access: only admin and manager may create or update companies; regulator, user, developer, auditor, and broker may view group/single pages but must not see create or management actions.
- Group page rows should assert the action group, the view link target, the update link target, and the delete control's identifying attribute. Read-only group assertions should retain the view link but explicitly assert that update and delete controls are absent.
- Single page assertions should verify management action controls structurally, including the update link target and the delete button type, instead of checking only that the controls exist.
- Update-page assertions must distinguish an empty create-form placeholder from an already-populated select; assert the selected value for update forms instead of requiring placeholder text.
- For denied management actions, assert the specific action control is absent rather than using broad text checks that can match nearby lifecycle labels such as `Suspended`.
- For finite browser-test events and fields, write each action explicitly instead of hiding them inside loops; this is especially important for FilePond attachments and upload waits so debugging order is obvious.
- Submit create and update forms through the configured `ButtonComponent` after synchronization; do not bypass the button with a forced DOM click.
- After create or update submission, wait for a distinctive post-submit page state such as `Company overview`, then assert the submitted title; do not use a form value as the navigation wait condition.
- Shared field components used by browser-tested forms must guard vee-validate error and state access so submit-time validation cannot crash on an unavailable field reference.
- Browser-tested location fields must use ref-safe geolocation access because class-style Vue proxies may unwrap VueUse refs before component methods read them.
- When create and update pages share a form, use the working create-page structure as the update-page reference while preserving the update route, prefilled state, and PUT request.
