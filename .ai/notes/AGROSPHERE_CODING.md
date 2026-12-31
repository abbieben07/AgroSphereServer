# AgroSphere coding preferences

## Reuse what we learn

1. Read these notes and the relevant topic notes first. Check the closest current AgroSphere example, including the owner's in-progress edits. A newer owner correction takes precedence over an older note.
2. Always compare the closest AgroSphere example with the owner's other projects. Start with CarbonRegistry or Swap and look across the workspace for the closest match to the task. Read the actual implementation, including where each responsibility lives. Follow current AgroSphere constraints and the owner's latest corrections.
3. As soon as a convention or correction is confirmed, update the relevant section with the rule, a local example and any important exception. Replace stale guidance. Keep credentials, personal data and temporary debugging details out of the notes.

## Work one action at a time

If a task is too complex for one pass, outline a few small steps and discuss any decision that affects the first step. Complete one step, explain what changed and what you checked, then ask for feedback and wait before continuing. Handle straightforward tasks in one pass.

When the user asks for login, implement login and its focused checks. Leave registration, verification, recovery and other actions alone. When working through actions one by one, stop after the current action. Respect files the user has cleared for their own work.

Trace the request from the named route through the controller and service to the response. Check the actual client payload. Keep the change small and preserve unrelated work.

## Write for the person debugging the code

Write the change as the owner would. Replicate the closest owner-written pattern, including structure, names, formatting, error handling and order of operations. If the owner's example solves the task in one line, keep it that simple. Check the final diff against that example before handing it back.

Before handing back a change, trace it as if debugging a failed request. Make it easy to see which input was used, which condition failed, where data changed and what the caller received. Simplify any step that needs a separate explanation to follow.

## Naming and structure

- Use the Select helper for remote Select2 searches and pagination on state and area fields.
- Give each model its own controller and service for its API actions. For example, organization creation belongs in `API/OrganizationController::create()`, `Organization/CreateRequest` and `OrganizationService::create(Organization &$organization, Fluent $data): void`. The controller creates the model and returns the resource. Profile setup handles the individual path.
- For string enums, follow `app/Enums/Plot/Soil.php`. Use the model namespace, uppercase case names, lowercase snake_case values and `EnumTrait`. It supplies `values()`, `asSelectArray()` and title-cased labels. Override `label()` for special wording as in `app/Enums/User/GidType.php`.
- Keep login easy to trace. Follow the owner's split in `AuthService` where `login()` checks credentials and `access()` handles the web session or mobile token. The controller calls the service and returns the response directly. Keep verification decisions out of the login controller. Preserve in-progress owner edits.
- Prefer a clear single word for actions. Keep the same verb across the route, controller and service. Preserve the owner's descriptive dependency names, including `$authService` in the API controller.
- Follow the owner's `app/Http/Controllers/API/AuthController.php` and `app/Services/AuthService.php` for structure. For example, `register()` passes `$request->fluentValidated()` directly to `$this->authService->register()`. The service assigns fields and saves the model, the model casts the password, and the controller returns HTTP 201. Check behavior separately before reusing unfinished code.
- Keep established class names and suffixes such as `AuthController`, `AuthService` and `LoginRequest`. Keep descriptive names where a single word would be ambiguous.
- Group named routes by controller. Keep validation in the domain Form Request using array rules. Pass validated data through the local `fluentValidated()` helper. Keep the controller focused on the request, service call and response.
- Put business rules in the matching service. Assign model fields explicitly. Preserve conditional associations and defaults. Avoid generic fill helpers, extra wrappers and speculative compatibility branches.
- For protected model actions, follow the sibling service gate pattern. Load the relationships needed by the resource before calling `toResource()`.
- Use the existing Vue component library. Order blocks as template, script, then style when needed. Use class components, decorators on separate lines, a class matching the filename and `toNative()`. Follow the local form, alert and field patterns.

## API routes

- Read `routes/api.php` before adding routes. For a full model group, follow `Route::name("farm.")->controller(FarmController::class)->group(...)` under the shared middleware. Put `GET farms` at the group level. Nest table and create under `farm`, then single, update and delete under `{farm}`. The address dropdowns use `StateController::group()` and `StateController::areas()`.
- Keep the path, action and route name consistent. For example, `Route::post("create", "create")->name("create")` gives `POST /api/farm/create` and `api.farm.create`. Keep applicable action middleware on that route. Preserve the separate Auth and State lookup patterns.

## Migrations

- Remove application models whose tables no longer have a migration, along with stale relationships and test references. Individual farmers are users. Keep the individual farmer type without a separate Individual model.

- Follow `database/migrations/2026_12_30_190842_create_plots_table.php` for key declarations. Use `$table->id()` for new entities and `$table->foreignIdFor(Farm::class)->constrained()` for model references. Put `nullable()` before `constrained()`. State and Area use ULIDs and Area references State by code. Farm, Plot, Address and Organization use integer IDs. Farm uses the farmable morph for User or Organization. Farm and Address store area_id and resolve State through Area.
- Group related columns with blank lines. Put indexes before the final `$table->timestamps()` and `$table->softDeletes()` in the create migration. Follow the owner’s anonymous migration, Blueprint closure and `Schema::dropIfExists()` style.

## Seeders

- Follow LGHGR (CarbonRegistry Server) UserSeeder, CompanySeeder and SiteSeeder. Seeders call model factories to create datasets. Seeders only specify quantity. Use createMany when the next factory lookup depends on the previous insert, as in AddressSeeder. Keep generated attributes and dataset definitions in factories. Use simple calls like `User::factory()->count(20)->create()`. Avoid custom dataset helpers and duplicate checks for generated batches. Avoid calling other seeders or using their helpers. Preserve the interactive administrator setup outside local and testing.

- List each model seeder explicitly in DatabaseSeeder in dependency order. Follow LGHGR's CompanyFactory and FacilityFactory. Look up eligible parents in the factory using `Model::inRandomOrder()->value("id") ?? Model::factory()`. Filter by relationship constraints where needed. Avoid selecting the latest batch in seeders. For cultivation, derive the farm from the selected plot and the crop from the selected variety.

## Database access

- Use Laravel Schema and Blueprint methods in migrations. Do not add `DB::statement()` calls. Include soft deletes on new models and their tables by default, using the Eloquent `SoftDeletes` trait and a matching `deleted_at` column. Use `$table->timestamps()` and `$table->softDeletes()` without timezone suffixes.

- The owner allows `php artisan db` for direct database access when needed.

## Crop

- Use the Crop migration and `app/Models/Crop.php` for enum examples. Single choices use `$table->enum(..., EnumClass::values())` and a matching Eloquent cast. Multiple choices use JSON and `AsEnumCollection::of(...)`. Reuse `Plot\Soil` for soil textures.
- Store the genus and the species epithet separately, for example `Zea` and `mays`. Compute `scientific_name` when both are present. Crop germination and maturity days describe reference durations. Cultivation dates describe individual plantings.

## Super Admin workspace

- Design the server dashboard and model pages around the Super Admin, who can view and manage data across the entire system. Dashboard totals and top-level lists cover all owners and organisations. Use ownership and membership to filter and navigate related records. Keep farmer-facing API access rules separate.
- The current admin guard uses Role::ADMIN for global Gate access. Plan the Super Admin experience first and discuss Manager permissions separately.

## Farm

- Keep computable measurements out of database columns. Farm size in hectares is the sum of the mapped plot areas. Preserve `Farm::area()` for the administrative Area. Plot and Cultivation calculate area from their PostGIS polygons. A user-entered declaration is separate from the calculated total.

- User preference — use group, create, single and update. Start with crop farms. Personal owners and members of the owning organization can edit. Direct assignments grant read access only.
- The current Farm migration requires location, and the model casts it as a polygon. Check older request and service code separately. Plots are scoped to their parent farm and send one GeoJSON Polygon feature as boundary. The existing PostGIS database may differ from fresh migrations.

## Check your own work

Review the diff for extra scope, naming, repeated logic and changes to the client contract. Check the success case and relevant failure case for the requested action. Follow the user's testing instructions and report what was actually verified. Keep the handoff short.

## Project references

Use CarbonRegistry Server for Laravel patterns and Swap Server for phone verification. Compare both projects' `database/seeders/DatabaseSeeder.php` for seeder registration. The paths below are relative to CarbonRegistry Server.

- Authentication and routes — `routes/api.php`, `routes/web.php`, `app/Http/Controllers/AuthController.php`, `app/Http/Requests/Auth/LoginRequest.php`, `app/Services/AuthService.php`
- Model actions — `app/Http/Controllers/WaterController.php`, `app/Services/WaterService.php`
- Shared form components and page structure — `resources/pages/auth/Login.vue`
- Use the shared App template for the admin dashboard. `dashboard.page` renders `resources/pages/admin/Dashboard.vue` for admins and managers. The top-level Dashboard.vue is an excluded starter page. Keep the sidebar aligned with registered web routes and submit logout by POST.
- Load Font Awesome once from the installed Font Awesome 7 package in `resources/scss/app.scss`. The bundled OneUI Font Awesome 6 styles override the current icon fonts if imported again.
- Follow LGHGR for resource pages. Use Group.vue, Single.vue, Create.vue and Update.vue with matching controller page methods and named routes. Compare CarbonRegistry Server resources/pages/user and company, including Datatable in Group.vue. Use Route::routes() with slug binding for Farm and ID binding for the others. The six modules use Datatable with named AJAX table, create and update routes. Each Create and Update page uses the matching model form and opens Single after saving. Keep admin queries separate from the farmer API. Farm and Plot use `title`, Plot uses `soil`, and Crop uses `name` and `code`.
- All admin account pages and AJAX routes require manageAdmins. Keep Role.ADMIN on the corresponding sidebar link. Users and Organisations share dashboard access. User farm counts cover direct ownership only.
