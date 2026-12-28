# Google Stitch UI Review Prompt

Use this brief when you want Google Stitch to review the app screens in this repository and propose UI/UX enhancements.

## Copy/Paste Prompt

```text
You are reviewing the UI of an existing Laravel + Inertia + Vue application.

Project context:
- The app uses Bootstrap-style utility classes and custom Vue components.
- Inertia pages live in `resources/pages`.
- Shared UI lives in `resources/vue/components`, `resources/vue/layouts`, and `resources/vue/templates`.
- The app already has many real screens, so focus on improving the current experience instead of redesigning everything from scratch.

Primary screens to review:
- List / grid pages such as:
  - `resources/pages/*/Group.vue`
  - `resources/pages/*/Activities.vue`
- Detail pages such as:
  - `resources/pages/*/Single.vue`
- Create / edit forms such as:
  - `resources/pages/*/Create.vue`
  - `resources/pages/*/Update.vue`
- Shared utility pages such as:
  - `resources/pages/Search.vue`
  - `resources/pages/Notifications.vue`
  - `resources/pages/Maintenance.vue`

What I want you to do:
1. Review the pages visually and identify UI/UX opportunities.
2. Focus on clarity, hierarchy, spacing, usability, accessibility, and responsiveness.
3. Suggest improvements that fit the existing product style rather than introducing a totally different design system.
4. Consider common issues such as:
   - crowded tables and poor information hierarchy
   - weak primary actions or confusing action placement
   - form layouts that feel too dense or too long
   - missing loading, empty, error, or success states
   - inconsistent spacing, alignment, typography, or card structure
   - mobile/tablet breakpoints that may break or feel cramped
   - weak feedback for destructive or high-risk actions
   - unclear section labeling or inconsistent page titles

What to review specifically:
- List pages: can users scan the data quickly and find the main action?
- Detail pages: is the summary information grouped logically?
- Forms: is the flow simple, efficient, and confidence-building?
- Search/filter pages: is the filtering experience discoverable and easy to reset?
- Notifications and maintenance screens: are states and next steps clear?
- Repeated patterns across pages: can they be standardized for consistency?

Constraints:
- Keep recommendations practical and implementable.
- Preserve the existing app’s tone and business context.
- Do not suggest generic “make it modern” advice without concrete UI changes.
- If a screen already works well, say so and explain what is strong about it.

Expected output:
- A prioritized list of UI/UX improvements.
- For each item, include:
  - the page or screen it applies to
  - the problem
  - the recommendation
  - why it matters
  - the expected user benefit
- Add a short overall summary with:
  - the biggest UX strengths you found
  - the biggest risks or friction points
  - the top 3 changes you would do first

Quality bar:
- Be specific, opinionated, and useful.
- Prefer clear product reasoning over visual buzzwords.
- If you infer something from the screenshots or page structure, say that it is an inference.
```

## How To Use It

1. Open the prompt above and paste it into Google Stitch.
2. Attach or reference the relevant screens from this codebase.
3. Ask Stitch to return a screen-by-screen review plus a prioritized improvement list.
4. Use the output as a design critique, not as final implementation instructions.

## What To Expect Back

When used well, Stitch should give you:
- a readable audit of each page type
- specific UI changes instead of vague design advice
- suggestions for better hierarchy, spacing, and actions
- notes about mobile and responsive behavior
- a prioritized set of improvements you can hand to a designer or developer

## Suggested Follow-Up Prompt

If you want a second pass, ask Stitch:

```text
Now turn those UI recommendations into a concise redesign plan. Group the changes into quick wins, medium-effort improvements, and larger redesign opportunities. Keep the recommendations aligned with the current app style and give me the rationale for each one.
```
