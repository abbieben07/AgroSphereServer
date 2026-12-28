# `#[Cached]` Property Hooks

A house pattern that the project uses heavily and that no generic
Laravel or PHP doc covers. Worth understanding before adding
computed properties to source models.

## The Pattern

```php
use App\Attributes\Model\Cached;
use App\Services\FooService;

class Foo extends Model
{
    #[Cached]
    public BaseCollection $emission {
        get => FooService::getEmission($this);
    }
}
```

Three pieces:

1. **`#[Cached]`** — a project attribute defined at
   `app/Attributes/Model/Cached.php`. The exact implementation
   (memoization? WeakMap? observer hook?) is opaque to callers;
   treat it as "this value is computed once and reused".

2. **PHP 8.4 property hook** — the `get =>` block is a read-only
   property hook. The model exposes a property that runs the
   closure each time the property is read **unless the
   `#[Cached]` attribute intercepts**.

3. **Service call** — the closure delegates to a static method on
   the matching `FooService`. Service methods are pure functions
   of the model state; they take `$this` and return
   `BaseCollection` / `int` / etc.

## When To Use

- Use `#[Cached]` for any computed property that:
  - is read more than once per request, OR
  - is expensive to compute (DB queries, big loops)
- The 20 source models have four `#[Cached]` properties each:
  `emission`, `emissions`, `equivalent`, `equivalents`.

## When NOT To Use

- Don't put `#[Cached]` on a property that's already O(1) (e.g.
  a property that just calls `Carbon::now()`)
- Don't put it on a method (`fn()`); the attribute targets
  properties with hooks
- Don't use it as a substitute for Laravel's built-in `Attribute`
  caching. They are different mechanisms.

## Adding a New Computed Property

If you need a new computed property on a source model:

1. Add the static method to `FooService` first
2. Add the `#[Cached]` property hook to the model
3. Document it in the model's PHPDoc with `@property-read` or
   `@property` so IDEs and static analyzers see it
4. If it's part of the source-model contract, add it to every
   one of the 20 models (see `refactor-recipes.md#bulk-rename-across-source-models`)

The `Activity` model is also a good local example of this pattern:
it exposes both `description` and `description_html` as cached
property hooks so the UI can choose plain text or trusted clickable
markup without recomputing the message.

## Renaming a Service Method

If you rename `FooService::getEmission` to `FooService::computeEmission`:

1. Update `app/Services/FooService.php`
2. `sed` the model file:

    ```bash
    sed -i '' 's|FooService::getEmission|FooService::computeEmission|g' app/Models/Foo.php
    ```

3. `vendor/bin/pint`
4. Run focused tests (the static method is the only call site,
   so this is a one-line change in 1+ files)

## Caveat: Older `Attribute` Pattern

A few older source models (e.g. `Furnace`) still use the
pre-`#[Cached]` Laravel `Attribute` pattern for one or two
properties:

```php
public function totalEmissions(): Attribute
{
    return Attribute::make(
        get: fn () => FurnaceService::getEmissions($this)
    )->shouldCache();
}
```

`->shouldCache()` is Laravel's built-in caching — equivalent in
spirit to `#[Cached]` but spelled differently. When refactoring,
prefer the `#[Cached]` property-hook form for consistency, but
don't do it as a drive-by in an unrelated PR.
