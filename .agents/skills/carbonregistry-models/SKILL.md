---
name: carbonregistry-models
description: "Use for CarbonRegistry model work: app/Models changes, source-model/service chains, cached property hooks, observers, policies, factories, relation wiring, and model-focused reviews."
---

# CarbonRegistry Models

Use this skill when working in `app/Models`, `app/Services`,
`app/Observers`, `app/Policies`, `database/factories`, or model tests.
It is also the right skill for reviewing the model layer before making
changes.

## Read First

Load the project-specific notes before editing:

- `.agents/project/README.md`
- `.agents/project/models.md`
- `.agents/project/architecture.md`
- `.agents/project/source-models.md`
- `.agents/project/cached-property-hooks.md`
- `.agents/project/filename-conventions.md`
- `.agents/project/refactor-recipes.md`
- `.agents/project/test-suite.md`

## What Matters Most

- Follow the closest sibling file, not a generic Laravel assumption.
- Source models are the dominant pattern in this codebase.
- `#[Cached]` property hooks are the default for computed model state.
- Keep the service, observer, policy, factory, and tests in sync with
  model changes.
- Do not normalize known local oddities unless the task is explicitly a
  consistency pass.

## Source-Model Checklist

For the 20 emission-source models:

- keep the `SourceModel` trait and `HasFactory`
- keep the matching `FooService` static API in sync
- keep the human-readable `description` aligned with the UI label
- keep `Entry` relations and `Catalog` through-relations in sync
- update `@property` PHPDoc blocks when adding or renaming fields
- prefer `#[Cached]` property hooks over legacy `Attribute` accessors

## Non-Source Models

- `Catalog` and `Entry` define the core reporting graph
- `Activity` is a searchable audit log with cached description helpers
- `Transaction` and `Certificate` have custom scopes and accessors
- `Fee` and `Trade` are money-centric models

## Review Checklist

Before finishing a model task, confirm:

- the model imports match local style
- casts and accessors are typed consistently
- relationships return the correct Eloquent type
- related PHPDoc blocks were updated
- tests cover the changed behavior

