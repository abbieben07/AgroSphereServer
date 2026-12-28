# Google Stitch Project Context

Use this document as the project brief when asking Google Stitch to review the UI and propose improvements.

## Product Summary

This application is a carbon registry and emissions management platform.

It is used to:
- collect emissions data from companies and facilities
- group that data into catalog/reporting periods
- review, approve, and complete submissions
- calculate surplus, deficit, penalties, and credits
- support carbon market activity such as sales, offers, and trades
- provide auditor, broker, regulator, manager, and user workflows

## Core User Journey

1. A company or operator enters emissions data.
2. The system aggregates that data into a catalog for a reporting period.
3. The catalog moves through submission, approval, and completion stages.
4. Credits, penalties, and market activity are derived from the result.
5. Brokers and trading participants manage sales, offers, and trades.

## Main Screen Types

Review these page patterns first:
- list and grid pages
- detail pages
- create and update forms
- search and utility pages
- dashboard or summary pages
- market workflow pages
- audit and approval pages

Representative routes and pages:
- `resources/pages/*/Group.vue`
- `resources/pages/*/Single.vue`
- `resources/pages/*/Create.vue`
- `resources/pages/*/Update.vue`
- `resources/pages/Search.vue`
- `resources/pages/Notifications.vue`
- `resources/pages/Maintenance.vue`

## What Stitch Should Evaluate

Ask Stitch to review:
- visual hierarchy
- spacing and density
- consistency between page types
- clarity of primary actions
- table readability
- form usability
- responsiveness on smaller screens
- status and feedback states
- trust and credibility for compliance workflows
- how the interface supports emissions accounting and carbon trading

## Expected Output

Ask Stitch to return:
- a screen-by-screen critique
- a prioritized list of improvements
- quick wins versus larger redesign opportunities
- recommendations for better hierarchy, spacing, and action placement
- notes about mobile behavior and responsive layout
- any assumptions it makes from the screenshots or code structure

## Success Criteria

The best answer should:
- stay aligned with a serious enterprise climate/compliance product
- make the platform easier to scan, trust, and operate
- help users move from emissions entry to approval and trading without confusion
- improve the UI without abandoning the existing app structure
