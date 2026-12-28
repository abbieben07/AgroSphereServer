# Refactor Recipes

Battle-tested recipes for changes that affect many files at once.

## Bulk Rename Across Source Models

When a trait or class used by all 20 source models needs renaming,
prefer `sed` over per-file `replace_in_file`. The diff tool's
`SEARCH/REPLACE` format requires unique anchors and one-line matches
often collide, producing silent no-ops.

### macOS / BSD sed

```bash
for f in app/Models/*.php; do
  sed -i '' 's|use App\\Traits\\IsSource;|use App\\Traits\\SourceModel;|g; s|use IsSource;|use SourceModel;|g' "$f"
done
```

Notes:

- `sed -i ''` is BSD/macOS syntax (empty backup suffix). On Linux use
  `sed -i` with no argument.
- Single-quote the script and use `|` as the delimiter so backslashes
  in `App\Traits` don't have to be escaped.
- Always run a verification `grep` immediately after.

### Verification

```bash
# 1. Old name is gone
grep -rn --include="*.php" "IsSource" app/

# 2. New name is wired
grep -rn --include="*.php" "SourceModel" app/ | wc -l   # expect 21 (1 trait + 20 models)

# 3. Imports are sorted (Pint will do this, but spot-check)
grep -l "use App\\\\Traits\\\\SourceModel;" app/Models/
```

### Preserve Git History

Use `git mv` to rename the trait file before mass-editing the
consumers:

```bash
git mv app/Traits/IsSource.php app/Traits/SourceModel.php
# then update the trait name and any self-references
# then run the sed loop
```

## Trait to Abstract Class

The codebase uses traits (`App\Traits\SourceModel`) but the domain
shape `Catalog → Entry → SourceModel` is set up as if `SourceModel`
were an abstract class. If asked to convert:

1. Create `app/Models/SourceModel.php` extending `Model`
2. Move the trait body into the class
3. Add `use HasFactory;` to the class body — but **abstract classes
   cannot have a typed factory**; you'll need to drop the
   `/** @use HasFactory<FooFactory> */` doc or move it to the child
4. Update each of the 20 models:
    - `extends Model` → `extends SourceModel`
    - Remove `use HasFactory;` (now inherited)
    - Drop the `/** @use HasFactory<...> */` doc comment
    - Remove the redundant `use App\Traits\SourceModel;` import
5. Delete `app/Traits/SourceModel.php`

Trade-off: traits are lower-friction (no parent-class-coupling,
no factory-typed-comment cleanup) and 20 source-style models is the
sweet spot where traits still scale. Only convert if a real need
forces it (e.g. adding common non-trait state, constructor
injection, or a common static method that needs `$this` binding).

## Renaming a Service Class

Each source model has a matching `App\Services\{Name}Service`. If
the model is renamed, the service should follow:

1. `git mv app/Services/OldService.php app/Services/NewService.php`
2. Update class name + namespace
3. `sed` across all `app/Models/<New>.php` for the import
4. `sed` across the four `get*` static method calls inside
   `<New>.php`
5. Update `tests/Feature/...` test files that reference the service
6. `vendor/bin/pint` to fix imports

## Updating PHPDoc `@property` Blocks

`Catalog` and `Entry` have large PHPDoc `@property-read` blocks
listing every source model. When adding a new source model, append
one line to each. When renaming, `sed` the property name (e.g.
`?Foo $foo` → `?Bar $bar`) across the two files.
