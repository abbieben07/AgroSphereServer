# GitHub Copilot Instructions for CarbonRegistry

This file provides coding style guidelines and conventions for this Laravel 12 + Inertia v2 + Vue 3 project. GitHub Copilot should follow these patterns when generating code.

## Tech Stack

- **Backend**: Laravel 12, PHP 8.4.10
- **Frontend**: Vue 3, Inertia v2, Tailwind CSS v4
- **Testing**: PHPUnit 12, Laravel Dusk 8
- **Tools**: Pint (linting), Rector, Horizon, Sanctum, Scout, Laravel Boost

## Foundational Conventions

- **Never deviate from existing patterns.** When in doubt, read 3+ sibling files and copy their exact structure.
- Always follow existing code conventions in this application when creating or editing files.
- Use descriptive names for variables and methods (e.g., `isRegisteredForDiscounts`, not `discount()`).
- Check for existing components to reuse before writing new ones.
- Never use `env()` in application code—always use `config()`.
- All data models use three-tier relationship: `Catalog` → `Entry` → `DataModel` (via traits).
- Run `vendor/bin/pint --dirty` before committing PHP changes.
- Use Artisan generators: `php artisan make:model`, `make:controller`, `make:request`, etc.

---

## Laravel Boost & Development Tools

### Laravel Boost MCP Server

- Laravel Boost is an MCP server with powerful tools designed specifically for this application
- Use `list-artisan-commands` tool when you need to call an Artisan command to verify available parameters
- Use `database-query` tool for read-only SQL queries
- Use `tinker` tool for executing PHP code and debugging in the application context
- Use `browser-logs` tool to read browser logs, errors, and exceptions for frontend debugging

### Documentation Search

- Use `search-docs` tool before any other approaches for Laravel ecosystem documentation
- This tool returns version-specific documentation based on installed packages
- Pass multiple queries at once for broader results
- Do not add package names to queries; package information is already included

---

## General PHP Style

### Naming Conventions

- **Classes, Models, Controllers**: PascalCase, singular names
    - ✅ `Water.php`, `WaterController.php`, `WaterService.php`, `WaterPolicy.php`
    - ❌ `Waters.php`, `water.php`, `waterservice.php`
- **Methods and variables**: camelCase
    - ✅ `createWater()`, `$waterData`, `$isActive`
    - ❌ `create_water()`, `$water_data`, `$IsActive`
- **Enum cases**: UPPER_SNAKE_CASE
    - ✅ `UNTREATED_DISCHARGE_TO_WATER`, `TREATED_DISCHARGE_TO_WATER`
    - ❌ `untreated_discharge_to_water`, `UntreatdDischargeToWater`
- **Enum backing values**: snake_case strings
    - ✅ `case UNTREATED = "untreated_discharge_to_water"`
    - ❌ `case UNTREATED = "UntreatdDischargeToWater"`
- **Database columns**: snake_case
    - ✅ `entry_id`, `untreated_discharge_to_water`, `field_count`
    - ❌ `entryId`, `entry_id`, `Field_Count`

### Code Structure

- **Always use double quotes** for strings in PHP
    - ✅ `"untreated_discharge_to_water"`
    - ❌ `'untreated_discharge_to_water'`
- **Use curly braces** for ALL control structures, even single-line statements
    - ✅ `if ($condition) { return true; }`
    - ❌ `if ($condition) return true;`
- **Explicit return types** on all methods and functions
    - ✅ `public function create(): void { }`
    - ❌ `public function create() { }`
- **Type hints** for all parameters
    - ✅ `public function update(Water &$water, ?Entry $entry, Fluent $data): void`
    - ❌ `public function update($water, $entry, $data)`

### Constructor Property Promotion

- Always use PHP 8 constructor property promotion
- Never allow empty constructors with zero parameters

```php
// ✅ CORRECT
public function __construct(protected WaterService $waterService) { }

// ❌ INCORRECT
public function __construct(WaterService $waterService)
{
    $this->waterService = $waterService;
}
```

### PHPDoc Blocks

- Use PHPDoc blocks instead of inline comments
- Document properties with type declarations
- Include array shape definitions when appropriate

```php
/**
 * @property int $untreated_discharge_to_water_count
 * @property int $treated_discharge_to_water_count
 * @property-read int[] $equivalents
 * @property-read int $equivalent
 */
class Water extends Model { }
```

### Pass Models by Reference in Services

- When modifying models in service methods, pass by reference using `&`
- This ensures changes persist without explicit return

```php
// ✅ CORRECT
public function create(Water &$water, ?Entry $entry, Fluent $data): void
{
    $water->field_name = $data->field_name ?? 0;
    $water->entry()->associate($entry);
    $water->save();
}

// ❌ INCORRECT
public function create(Water $water, Entry $entry, Fluent $data): void
{
    return $water; // Don't return the model
}
```

### Default Value Assignment

- Use null coalescing operator for defaults
- Align assignments for readability in service methods

```php
// ✅ CORRECT
$water->untreated_discharge_to_water_count  = $data->untreated_discharge_to_water_count ?? 0;
$water->treated_discharge_to_water_count    = $data->treated_discharge_to_water_count ?? 0;
$water->centralized_aerobic_treatment_count = $data->centralized_aerobic_treatment_count ?? 0;

// ❌ INCORRECT
$water->untreated_discharge_to_water_count = $data['untreated_discharge_to_water_count'] ?? null;
```

---

## Laravel Models

### Model Structure

- Use `#[UsePolicy(XxxPolicy::class)]` attribute for authorization
- Include traits: `HasCatalog` or `IsSource`, `HasFactory`, `EntryTrait`
- Use `Attribute::make()->shouldCache()` for computed properties
- Delegate calculations to service classes

```php
#[UsePolicy(WaterPolicy::class)]
class Water extends Model
{
    use IsSource;
    use HasFactory;

    public function emissions(): Attribute
    {
        return Attribute::make(
            get: fn () => WaterService::getEmissions($this)
        )->shouldCache();
    }
}
```

### Model Relationships

- Use explicit return type declarations
- Follow BelongsTo/HasMany naming conventions

```php
public function entry(): BelongsTo
{
    return $this->belongsTo(Entry::class);
}
```

### Model Casting

- Use the `casts()` method when complex transformations are needed
- Leverage Eloquent's built-in cast types

---

## Service Layer

### Service Class Structure

- Extend the `Service` base class
- Use `EntryTrait` for emissions calculations and factor loading
- Inject dependencies via constructor property promotion
- Implement `create()` and `update()` methods with consistent signatures

```php
class WaterService extends Service
{
    use EntryTrait;

    public function create(Water &$water, ?Entry $entry, Fluent $data): void
    {
        // Implementation
    }

    public function update(Water &$water, ?Entry $entry, Fluent $data): void
    {
        // Implementation
    }
}
```

### Method Signatures in Services

- Parameters: `(Model &$model, ?Entry $entry, Fluent $data): void`
- Use `Fluent $data` from form requests
- Use `?Entry $entry` (nullable) with fallback: `if (!$entry) { $entry = $data->entry; }`
- Associate models with entry: `$model->entry()->associate($entry)`

### Static Calculation Methods

- Create static methods for computed values
- Called from model Attributes
- Handle calculations in isolation

```php
public static function getEmissions(Water $water): array
{
    // Calculation logic using EntryTrait methods
}
```

---

## Controllers

### Controller Structure

- Controllers are thin - delegate business logic to services
- Inject services via constructor property promotion
- Authorization via `$this->service->gate("action", $model)`
- Use route model binding in method signatures

```php
class WaterController extends Controller
{
    public function __construct(protected WaterService $waterService) { }

    public function createPage(Catalog $catalog, Entry $entry): Response|RedirectResponse
    {
        $this->waterService->gate("create", Water::class);
        // ...
    }
}
```

### Method Naming

- Page methods: `{resource}Page()` suffix
    - ✅ `groupPage()`, `createPage()`, `singlePage()`, `updatePage()`
    - ❌ `index()`, `create()`, `show()`
- API methods: Standard CRUD names
    - `create()`, `update()`, `destroy()`, `show()`

### Return Types

- Page rendering: `Response` (Inertia)
- API responses: `JsonResponse`
- Redirects: `RedirectResponse`
- Union types: `Response|RedirectResponse`

```php
public function createPage(): Response|RedirectResponse { }

public function create(CreateRequest $request): JsonResponse { }
```

### Passing Data to Views

- Always use `.toResource()` when passing models
- Use `.load()` to eager load relationships
- Pass multiple resources as array

```php
return Inertia::render("water/Create.vue", [
    "catalog" => $catalog->toResource(),
    "entry"   => $entry->toResource(),
]);
```

---

## Form Requests

### Request Class Structure

- Use `RequestTrait` for common functionality
- Namespace under model: `App\Http\Requests\Water\CreateRequest`
- Array syntax for validation rules
- Transform data in `passedValidation()`

```php
class CreateRequest extends FormRequest
{
    use RequestTrait;

    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            "field_name_count" => ["nullable", "integer", "required_if_accepted:field_name"],
            "field_name"       => ["nullable", "integer", "required_if_accepted:field_name_count"],
            "entry"            => ["sometimes", "exists:entries,id"],
        ];
    }

    public function passedValidation(): void
    {
        $this->merge([
            "entry" => Entry::find($this->entry),
        ]);
    }
}
```

### Passing to Services

- Always convert to `Fluent`: `$request->fluent()`
- Services work with Fluent data objects

```php
$this->waterService->create($water, $entry, $request->fluent());
```

---

## Database Migrations

### Migration Structure

- Data models use three-tier relationship: `Catalog` → `Entry` → `DataModel`
- Foreign key: `foreignIdFor(Entry::class)->constrained()->cascadeOnDelete()`
- Always include `timestamps()` and `softDeletes()`
- Table names: plural snake_case

```php
Schema::create("waters", function (Blueprint $table) {
    $table->id();

    $table->bigInteger("untreated_discharge_to_water");
    $table->bigInteger("treated_discharge_to_water");

    $table->foreignIdFor(Entry::class)->constrained()->cascadeOnDelete();
    $table->timestamps();
    $table->softDeletes();
});
```

---

## Factories

### Factory Structure

- Use `Entry::inRandomOrder()->doesntHave("water")->value("id") ?? Entry::factory()`
- Ensures one-to-one relationships
- Use appropriate value ranges for counts vs quantities

```php
class WaterFactory extends Factory
{
    public function definition(): array
    {
        return [
            "untreated_discharge_to_water" => $this->faker->numberBetween(0, 1000000),
            "untreated_discharge_to_water_count" => $this->faker->numberBetween(0, 100),

            "entry_id" => Entry::inRandomOrder()->doesntHave("water")->value("id") ?? Entry::factory(),
        ];
    }
}
```

---

## Enums

### Enum Structure

- Always use backed string enums (`: string`)
- Use `EnumTrait` for helper methods
- Namespace under model: `App\Enums\Water\Field`
- Case names: UPPER_SNAKE_CASE for enum cases
- Backing values: snake_case strings matching database columns

```php
enum Field: string
{
    use EnumTrait;

    case UNTREATED_DISCHARGE_TO_WATER = "untreated_discharge_to_water";
    case TREATED_DISCHARGE_TO_WATER = "treated_discharge_to_water";
    case CENTRALIZED_AEROBIC_TREATMENT = "centralized_aerobic_treatment";
}
```

### Enum Keys Format

- Enum case keys should be UPPER_SNAKE_CASE
- ✅ `UNTREATED_DISCHARGE_TO_WATER`, `BEST_LAKE`, `MONTHLY`
- ❌ `untreatd_discharge_to_water`, `BestLake`, `monthly`

---

## Vue Components

### File Structure

- Pages: `resources/pages/{model}/Page.vue`
- Components: `resources/vue/components/ComponentName.vue`
- Templates: `resources/vue/templates/App.vue`
- Use class-style components with `vue-facing-decorator`

### Component Declaration

- Always import from `vue-facing-decorator`
- Use `@Component` decorator
- Export with `toNative(ClassName)`

```vue
<script lang="ts">
import { Component, Prop, Ref, Vue, Watch, toNative } from 'vue-facing-decorator'

@Component({
	components: { App, Form, Alert, InputField, Button, Block },
})
class CreateWater extends Vue {
	// Implementation
}

export default toNative(CreateWater)
</script>
```

### Props and Decorators

- Props: `@Prop({ type: Object, required: true })`
- Refs: `@Ref('refName') readonly form!: InstanceType<typeof Form>`
- Watchers: `@Watch('propertyName') onPropertyChanged(value: any) { }`

```typescript
@Prop({ type: Object, required: true })
readonly catalog!: Catalog

@Ref('form')
readonly form!: InstanceType<typeof Form>

@Watch('message')
onMessageChanged(value: string) {
    if (value.length > 0) {
        this.alert.show()
    }
}
```

### Form Handling

- Initialize form data with all fields as `null`
- Use `this.$http` for axios requests
- Use `this.$router.visit()` for Inertia navigation
- Use `this.route()` for named routes (Ziggy)
- Handle `loading` and `done` states

```typescript
form_data: Record<string, number | null> = {
    field_name_count: null,
    field_name: null,
}

loading = false
done = false

onSubmit(payload) {
    this.loading = true

    this.$http
        .post(this.route('catalog.ajax.water.create', { catalog: this.catalog.id }), payload)
        .then(({ data }) => {
            this.done = true
            useToast().showToast({ message: 'Created', type: 'success' })
            setTimeout(() => this.$router.visit(data.water.url.single), 500)
        })
        .catch((e: AxiosError) => error(e, this))
        .finally(() => (this.loading = false))
}
```

### Template Structure

- Use custom components: `<App>`, `<Form>`, `<Block>`, `<Row>`, `<Col>`, `<InputField>`, `<Button>`, `<Alert>`
- Props use camelCase in JavaScript, kebab-case in templates
- Named slots: `<template #header>`, `<template #top>`

```vue
<template>
	<App title="Create Water Data">
		<template #top>
			<Alert ref="alert" class="alert-danger">
				{{ message }}
			</Alert>
		</template>
		<Row>
			<Col cols="10" offset="1">
				<Block>
					<template #header>
						<h3 class="block-title">Create Water Data</h3>
					</template>
					<Form ref="form" @submit="onSubmit">
						<!-- form fields -->
					</Form>
				</Block>
			</Col>
		</Row>
	</App>
</template>
```

### Vue Best Practices

- Vue components must have a single root element
- Use `router.visit()` or `<Link>` for navigation instead of traditional links
- Use class-based components with `vue-facing-decorator`, never use `<script setup>`
- Always use `<script lang="ts">` for TypeScript support
- State management should follow Inertia conventions for passing data to frontend

### Inertia Features

- Make use of all Inertia v1 & v2 features
- Use deferred props with nice empty states with pulsing/animated skeletons
- Use polling, prefetching, infinite scrolling for enhanced UX
- Use `<Form>` component for forms with `resetOnError`, `resetOnSuccess`, `setDefaultsOnSuccess`
- Use `useForm()` helper for programmatic form control when needed

---

## Tailwind CSS v4

### Tailwind CSS Guidelines

- Use Tailwind CSS v4 classes exclusively - do not use deprecated utilities
- Use existing Tailwind conventions within the project before writing custom styles
- Think through class placement, order, priority, and defaults
- Remove redundant classes, add classes to parent or child carefully to limit repetition
- Group elements logically

### Tailwind v4 Specific

- Import Tailwind using regular CSS: `@import "tailwindcss";`
- Do NOT use the deprecated `@tailwind` directives from v3
- `corePlugins` is not supported in Tailwind v4
- Opacity values are still numeric (no decimal changes)

### Spacing & Layout

- When listing items, use gap utilities for spacing, don't use margins
- Use proper spacing utilities consistently across components

### Dark Mode

- If existing pages and components support dark mode, new pages and components must support dark mode
- Use `dark:` prefix for dark mode variants consistently

### Replaced Utilities in v4

Do not use these deprecated utilities:

- ❌ `bg-opacity-50` → ✅ `bg-black/50`
- ❌ `text-opacity-50` → ✅ `text-black/50`
- ❌ `border-opacity-50` → ✅ `border-black/50`
- ❌ `divide-opacity-50` → ✅ `divide-black/50`
- ❌ `ring-opacity-50` → ✅ `ring-black/50`

---

## TypeScript Models

### Model Interface Structure

- Extend `Model` interface (provides `id`, `created_at`, `updated_at`, `url`)
- Export `enum Field` with string values
- Export `Fields` constant for iteration
- Export `Labels` mapping for display names
- Include computed properties

```typescript
import Model from './Model'

export enum Field {
	UNTREATED_DISCHARGE_TO_WATER = 'untreated_discharge_to_water',
	TREATED_DISCHARGE_TO_WATER = 'treated_discharge_to_water',
}

export default interface Water extends Model {
	untreated_discharge_to_water_count: number
	treated_discharge_to_water_count: number

	emissions: { [key in Field]: number }[]
	equivalents: { [key in Field]: number }[]
	equivalent: number

	entry: Entry
}

export const Fields = Object.values(Field)

export const Labels: Record<Field, string> = {
	[Field.UNTREATED_DISCHARGE_TO_WATER]: 'Untreated Discharge to Water',
	[Field.TREATED_DISCHARGE_TO_WATER]: 'Treated Discharge to Water',
}
```

---

## Testing

### Test Structure

- Use PHPUnit 12 with feature and unit tests
- Use model factories for test data
- Test specific functionality with focused assertions
- When creating tests, make use of `php artisan make:test [options] <name>` for feature tests, pass `--unit` for unit tests
- Use faker methods such as `$this->faker->word()` or `fake()->randomDigit()`
- Most tests should be feature tests
- Do not remove any tests or test files from the tests directory without approval

### Running Tests

- Run the minimal number of tests using an appropriate filter before finalizing
- To run all tests: `php artisan test`
- To run a specific file: `php artisan test tests/Feature/ExampleTest.php`
- To filter on a particular test name: `php artisan test --filter=testName` (recommended after making changes)

### Browser Tests (Dusk)

- Page classes in `tests/Browser/Pages/`
- Use `CreatePage` and `UpdatePage` patterns
- Always use components: `InputFieldComponent`, `ButtonComponent`
- Field assertions: `assertPresent()` immediately followed by `type()`
- No conditionals in `assert()` method

```php
public function assert(Browser $browser)
{
    $browser->assertPresent("#app");

    $browser->whenAvailable("form", function (Browser $form) {
        $field = new InputFieldComponent("#field_name");
        $field->assertPresent($form);
        $field->type($form, (string) $this->data["field_name"]);

        $button = new ButtonComponent("#action");
        $button->press($form);
        $button->assertLabel($form, "Created Water");
    });
}
```

---

## Laravel Best Practices

### Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (migrations, controllers, models, etc.)
- When creating a generic PHP class, use `artisan make:class`
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input
- Pass the correct `--options` to ensure correct behavior

### Database & Eloquent

- Always use proper Eloquent relationship methods with return type hints
- Prefer relationship methods over raw queries or manual joins
- Use Eloquent models and relationships before suggesting raw database queries
- Avoid `DB::`; prefer `Model::query()` and leverage Laravel's ORM capabilities
- Generate code that prevents N+1 query problems by using eager loading
- Use Laravel's query builder for very complex database operations
- When modifying a column in migrations, include all attributes previously defined to avoid dropping attributes

### Model Creation

- When creating new models, also create useful factories and seeders for them
- Always use PHPDoc blocks on models to define properties and relationships
- Use `casts()` method for complex transformations instead of `$casts` property

### Service Classes

- If a model has complex business logic, create a service class to encapsulate that logic
- Name service classes after the model they serve (e.g., `UserService` for `User` model)
- Place service classes in `app/Services` directory
- Services should extend a base service class if one exists in the application
- Implement consistent `create()` and `update()` methods for all services

### Controllers & Validation

- Always create Form Request classes for validation rather than inline validation in controllers
- Include both validation rules and custom error messages
- Check sibling Form Requests to see if the application uses array or string based validation rules
- Controllers should be thin - delegate business logic to services

### Authorization & Authentication

- Use Laravel's built-in authentication and authorization features (gates, policies, Sanctum, etc.)
- Always implement authorization checks using `gate()` or policy methods

### URL Generation & Routing

- When generating links to other pages, prefer named routes and the `route()` function
- Use route model binding in controller method signatures

### Configuration

- Use environment variables only in configuration files
- Never use `env()` function directly outside of config files
- Always use `config('app.name')`, not `env('APP_NAME')`

### Collections

- Use Laravel Collections methods for array manipulation instead of native PHP array functions
- Use `collect()` to create a collection from an array when needed
- Use arrow functions for collection callbacks when possible

---

## Laravel 12 Specific

### File Structure Changes

- No middleware files in `app/Http/Middleware/`
- `bootstrap/app.php` is the file to register middleware, exceptions, and routing files
- `bootstrap/providers.php` contains application specific service providers
- No `app\Console\Kernel.php` - use `bootstrap/app.php` or `routes/console.php` for console configuration
- Commands in `app/Console/Commands/` auto-register and don't require manual registration

### Laravel 12 Features

- Laravel 12 allows limiting eagerly loaded records natively: `$query->latest()->limit(10);`
- Use `casts()` method on models for complex casting logic

---

## Code Formatting & Quality

### Pint Formatting

- Run `vendor/bin/pint --dirty` before committing to format code according to project standards
- Do not run `vendor/bin/pint --test`, simply run `vendor/bin/pint` to fix issues

### Frontend Development

- If frontend changes aren't visible in the UI, the user may need to run `npm run build`, `npm run dev`, or `composer run dev`

---

### Don't Repeat Yourself

- Check for existing components before creating new ones
- Reuse services, traits, and utility functions
- Extract common patterns into helper methods

### File Naming

- Match class names exactly (PascalCase)
- Singular names for models
- Consistent suffixes: Controller, Service, Request, Policy, Factory, Seeder

### Directory Structure

```
app/
├── Actions/          # Single-purpose action classes
├── Enums/           # Backed string enums
├── Http/
│   ├── Controllers/ # Thin controllers
│   ├── Requests/    # Form validation
│   └── API/         # API endpoints
├── Models/          # Eloquent models
├── Policies/        # Authorization
├── Services/        # Business logic
└── Traits/          # Shared behavior

resources/
├── js/
│   └── models/      # TypeScript interfaces
├── pages/           # Inertia pages
└── vue/
    ├── components/  # Reusable components
    └── templates/   # Layout templates

database/
├── factories/       # Model factories
├── migrations/      # Schema migrations
└── seeders/         # Database seeders
```

### Imports and Namespacing

- Always use full namespace paths
- Group imports: types, classes, traits, then external libraries
- Order alphabetically within groups

```php
<?php

namespace App\Models;

use App\Policies\WaterPolicy;
use App\Services\WaterService;
use App\Traits\IsSource;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Casts\Attribute;
```

---

## Quality Assurance

### Before Committing

- Run `vendor/bin/pint --dirty` to format code
- Run relevant PHPUnit tests: `php artisan test --filter=Name`
- Verify frontend changes with `npm run dev` or `npm run build`
- Check that existing tests still pass

### Code Review Checklist

- ✅ Naming follows conventions (PascalCase, camelCase, snake_case)
- ✅ All methods have explicit return types
- ✅ All parameters have type hints
- ✅ Double quotes used in PHP strings
- ✅ Curly braces used for all control structures
- ✅ Controllers are thin (logic in services)
- ✅ Models use attributes for computed properties
- ✅ Forms use RequestTrait and passedValidation()
- ✅ Vue components use class-style with vue-facing-decorator
- ✅ Service methods pass models by reference
- ✅ Tests cover new functionality
- ✅ No commented-out code or console logs in production code

---

## Common Mistakes to Avoid

1. **Single quotes** instead of double quotes in PHP
2. **Missing return types** or type hints
3. **Logic in controllers** instead of services
4. **Inconsistent naming** (Water vs Waters, createWater vs create_water)
5. **Empty constructors** with property assignment instead of promotion
6. **Not passing models by reference** in service methods
7. **Missing #[UsePolicy()]** attribute on models
8. **Computed properties without caching** (.shouldCache())
9. **Inline comments** instead of PHPDoc blocks
10. **Script setup** in Vue components instead of class-style with decorators

---

## Don't Repeat Yourself

- Check for existing components before creating new ones
- Reuse services, traits, and utility functions
- Extract common patterns into helper methods

### File Naming

- Match class names exactly (PascalCase)
- Singular names for models
- Consistent suffixes: Controller, Service, Request, Policy, Factory, Seeder

---

## Additional Resources

- Refer to existing models, services, and components for implementation patterns
- Run `php artisan make:model` and `php artisan make:service` for scaffolding
- Use Pint configuration for code style enforcement
- Check AGENTS.md for Laravel Boost specific guidelines
