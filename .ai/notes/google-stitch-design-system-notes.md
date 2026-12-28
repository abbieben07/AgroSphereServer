# Google Stitch Design System Notes

Use this document when you want Stitch to understand the current visual system before proposing a redesign.

## Current Visual Character

The app currently feels like an enterprise Bootstrap-based dashboard with a strong compliance/data-management bias.

The existing style leans toward:
- dense information layouts
- dark side navigation and headers
- bordered blocks and cards
- table-heavy screens
- compact forms
- utility-driven spacing and structure

## Theme Direction

The theme is built around climate and environmental language:
- primary green for core actions
- darker forest tones for shell and contrast
- blue for analytics and reporting
- amber for warnings
- red for critical emission or risk states

The palette also includes a broad set of domain colors for emissions, registry, audit, transport, water, agriculture, and energy contexts.

## Important UI Primitives

These are the core building blocks currently used in the app:

- `Block`
  - primary container for sections
  - uses a bordered card-like wrapper
  - supports header, content, and footer slots

- `Card`
  - simpler content wrapper
  - used for lighter panel-style layouts

- `TextBlock`
  - key detail component for label/value pairs
  - used heavily on detail pages
  - works best for dense record summaries

- `Alert`
  - used for flash messages and validation or system notices
  - currently quite flat and minimal

- `Datatable`
  - central pattern for list pages
  - supports scopes, server-side search, filters, and actions
  - produces very dense information tables

- `Button`
  - permission-aware action button
  - uses action states like normal, loading, and done

## Observed Design Strengths

- the system already has a strong business/compliance structure
- the palette is conceptually aligned with emissions and climate work
- the information architecture supports complex records and workflows
- the app uses reusable primitives for blocks, data tables, and labeled values

## Observed Design Friction

- pages are often visually dense
- many screens likely need stronger hierarchy and breathing room
- table pages may be hard to scan on mobile
- detail screens may need better grouping and summary treatment
- alerts, empty states, and loading states could be more expressive
- the current look is functional, but not yet visually distinctive enough for a climate registry product

## Direction To Ask Stitch For

Ask Stitch to propose improvements that:
- preserve the enterprise/compliance feel
- improve clarity and hierarchy
- introduce stronger summary sections and KPI-style blocks where useful
- make data-rich pages easier to scan
- create better separation between emissions collection and carbon market actions
- keep the existing theme foundation, but make it feel more polished and intentional

## What Not To Ask For

Avoid a redesign that:
- ignores the existing Bootstrap/component structure
- replaces the app with a generic SaaS style
- makes the UI overly playful or consumer-like
- removes the compliance and registry seriousness of the product
