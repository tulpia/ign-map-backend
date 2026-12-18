# TrailMarker – Backend (Laravel API)

The API for ign-map. Read `../CLAUDE.md` for the cross-repo contract: endpoints, auth flow, response shapes.

## Stack
- Laravel 12 on PHP 8.2+, MySQL, with the **Laravel 11+ structure**: routing, middleware (`statefulApi()`, `throttleApi()`, the `guest`/`verified` aliases) and exception handling are configured in `bootstrap/app.php`; `bootstrap/providers.php` lists the only provider, `AppServiceProvider` (rate limiter, reset-password URL, `withoutWrapping`, lazy-loading guard). There is no HTTP/console kernel, `RouteServiceProvider` or `AuthServiceProvider`. Policies are auto-discovered, commands in `app/Console/Commands` too. `GET /up` is the health check.
- Sanctum (SPA session auth, guard `web`), Breeze-style auth controllers in `app/Http/Controllers/Auth`
- `spatie/laravel-query-builder` handles filtering and sorting. `sibyx/phpgpx` (pinned to 1.3.0) parses GPX files.
- PHPUnit 11, Pint

## Commands
The dev environment is **Docker Compose** (not Sail): `app` (PHP-FPM 8.2), `nginx` (port 8000), `mysql` (8.4, port 3306) and `mailpit` (UI on 8025). Config lives in `docker-compose.yml`, `Dockerfile` (targets `dev` and `prod`) and `docker/`. Run PHP tooling inside the `app` container:
```bash
make setup                        # first run: .env from .env.example, build, start
make up / make down / make logs
make artisan c="route:list --path=api"
make migrate | make fresh | make test | make pint | make shell
# equivalent raw form: docker compose exec app php artisan <cmd>
```
On each start, `docker/php/entrypoint.sh` installs vendor (if missing), generates `APP_KEY` (if empty), runs `storage:link`, and runs `migrate` (unless `RUN_MIGRATIONS=false`). The container runs as UID/GID 1000 so files on the bind mount stay owned by the host user. Compose sets `DB_HOST=mysql` and `MAIL_HOST=mailpit` itself, so `.env` can keep `127.0.0.1`. The `ign_map_testing` DB is created by `docker/mysql/init/` when the MySQL volume is first created. To re-run that script, use `docker compose down -v`, which **deletes the dev data**.

The API is at `http://localhost:8000/api`. The SPA (Vite, `:5173`) must be allowed by `FRONTEND_URL` and `SANCTUM_STATEFUL_DOMAINS` in `.env`.

Tests run on MySQL, using the `ign_map_testing` database that `phpunit.xml` forces. `RefreshDatabase` wipes it on every run. Docker creates it automatically. Outside Docker, run `CREATE DATABASE ign_map_testing;` once.

## Architecture: request → controller → action → model
```
routes/api.php            apiResource routes; auth via the auth:sanctum group (+ require routes/auth.php)
Http/Requests/<Domain>/   Form Requests: validation (+ authorize() on update requests)
Http/Controllers/         thin; plain CRUD inline, workflows delegated to Actions; authorize via policies
Actions/Trail/            multi-step workflows only (files + GPX + transaction); one public execute()
Queries/                  TrailIndexQuery: the spatie QueryBuilder of GET /trails (filters, sorts, includes)
QueryBuilder/             custom spatie pieces (IncludeAvisWithAuthor, Filters/BucketsFilter, Sorts/KmEffortSort)
Services/                 wrappers around third-party libs and APIs (GpxService → phpGPX, GeocodingService → IGN reverse geocoding)
Support/                  static reference data (Departments: INSEE code → name)
Http/Resources/           JSON shape (TrailResource, AvisResource, TrailListResource)
Policies/                 ownership checks (user_id === auth id); auto-discovered by name
Enums/<Domain>/           backed enums (TrailTechnicity is int 1–4, the others strings), cast on models, validated with Rule::enum
```

### Conventions to follow
- **Controllers stay thin, without ceremony.** A one-line Eloquent call (`$model->update($data)`) stays in the controller. Create an Action (`app/Actions/<Domain>/<Verb><Model>Action.php`, single `execute(...)`, injected through constructor property promotion) only for a real workflow: several writes, files, external services. Auth is declared on the routes, not in controller constructors (the base `Controller` is empty).
- **Trail file handling** lives in `BaseTrailAction` (`transaction`, `handleTrace`, `handleImages`). Reuse it instead of duplicating storage code. Files go on the `public` disk: GPX in `traces/`, images in `traces/images/`. Run trail writes through `$this->transaction(...)`: it deletes new files if the DB transaction fails and deletes replaced files only after it commits. `DeleteTrailAction` reads the file paths **before** deleting, because the FK cascade removes the `trail_images` rows with the trail.
- **Validation**: always use a Form Request in `app/Http/Requests/<Domain>/`. Name it `<Model>StoreRequest`/`<Model>UpdateRequest` (Trail, Avis) or `Store<Model>Request` (TrailList). Both patterns exist; match the domain you are in. Pass `$request->validated()` to actions, never `$request->all()`.
- **Authorization** always goes through a policy, and never builds the 403 by hand. When the action has a Form Request with a body (update), check it in `authorize()` (`$this->user()->can('update', $this->route('trail'))`), so a non-owner gets a 403 before validation. Otherwise (show, destroy, list trails) call `Gate::authorize('delete', $model)` in the controller. Both render `{ "message": "This action is unauthorized." }`.
- **Responses**: return a Resource for entities, including after store (201 automatically) and update. Don't return `{ message }` bodies. `JsonResource::withoutWrapping()` is global. Paginated `::collection($paginator)` still wraps in `data`. Use `response()->noContent()` for deletes. Any change to a Resource's shape is a breaking change for `ign-map/src/api/*/*.d.ts`, so update the TS types too.
- **Filtering and sorting** for list endpoints go through `QueryBuilder::for(...)->allowedFilters/allowedSorts/allowedIncludes`. Don't parse query params by hand. Use the built-in filters (`partial`, `exact`, `operator(...)`) before writing a callback or a custom `Filter`. Unknown filters/sorts are a 400. For trails it all lives in `App\Queries\TrailIndexQuery`: distance and D+ bands go through `BucketsFilter` (bands combined with OR, `[min, max)`; `fastpack` is accepted as a distance band and matches `is_fastpack`), the `km_effort` sort through `KmEffortSort`. The bbox and `per_page` (1–100, default 12) are the exception: validated by `TrailIndexRequest`, then a plain `when(...)` clause.
- **Eager loading**: lazy loading throws outside production (`Model::preventLazyLoading` in `AppServiceProvider`), so an N+1 fails the tests. Load what the Resource touches: `Trail::withSummary()` (query scope) or `$trail->loadSummary()` give images, `avis_count` and `avis_avg_note`; add `avis.user:id,name` when reviews are printed. `?include=avis` on the index goes through `App\QueryBuilder\IncludeAvisWithAuthor` for that reason.
- **Style**: PSR-12 and Pint (`pint --dirty` before committing). Typed params, return types and properties everywhere. Pint's Laravel preset removes `@param`/`@return` tags that only repeat the signature, so write a PhpDoc summary and keep the tags that add information (array shapes, generics, `@throws`). Casts go in a `casts()` method and accessors use `Attribute::make`/`Attribute::get`.
- **Migrations**: add new migrations. Never edit old ones. Write a real `down()` (many existing migrations leave it empty, so don't copy that).
- **Tests**: Feature tests in `tests/Feature/<Domain>/`. Use `Sanctum::actingAs($user)`, `Storage::fake('public')` and `UploadedFile::fake()` for uploads. `Tests\TestCase` calls `Http::preventStrayRequests()`, so no test reaches a real API: use `$this->fakeGeocoding('Town', '74')` or `Http::fake([...])`. Factories exist for `User`, `Trail`, `Avis` and `TrailList`. GPX fixtures live in `tests/Fixtures/gpx/`; `$this->gpxUpload('track')` (in `Tests\TestCase`) turns one into an upload. Tests that need a real session (login/logout) must send an `Origin` header from `sanctum.stateful`, as `AuthenticationTest` does. Auth routes are under `/api` like the rest.

## Domain model
| Model | Table | Key fields | Relations |
|---|---|---|---|
| `User` | `users` | name, email, password | hasMany trails, avis, lists |
| `Trail` | `trails` | title (unique), description, trace (path), latitude, longitude (GPX start), city, department (reverse geocoded, nullable), distance (km), denivele (m), denivele_negatif (m), altitude_min, altitude_max (m), is_loop (all four nullable until `trails:refresh-stats`), technicity (int enum 1–4), time_to_complete (min, nullable); race: is_race, race_start_at, race_end_at, race_url, race_cutoffs (json), race_aid_stations (json); fastpack: is_fastpack, stages (json) | belongsTo user; hasMany images, avis; belongsToMany lists |
| `TrailImage` | `trail_images` | path; appended `url` | belongsTo trail |
| `Avis` (review) | `avis` | note (1–5), description (nullable); unique (user_id, trail_id) | belongsTo user, trail |
| `TrailList` | `lists` | name (≤30) | belongsTo user; belongsToMany trails via `trail_lists(list_id, trail_id)` |
| `Gel` | `gels` | brand, name (unique together), carbs_g, sodium_mg, caffeine_mg, weight_g, volume_ml, source_url, checked_at | none: reference catalogue for the carbs calculator. Rows come from `GelSeeder` (idempotent upsert), which the migration and `DatabaseSeeder` call: a test that needs them must `$this->seed(GelSeeder::class)`, because the schema dump carries no data |

- `distance`, `denivele`, `denivele_negatif`, `altitude_min`, `altitude_max`, `is_loop` (start and finish within `GpxService::LOOP_TOLERANCE_M` = 200 m), `latitude` and `longitude` are **computed from the GPX** by `GpxService::parse()` on store, and on update when a new trace is uploaded (`Trail::fillGpxStats()` maps them to columns). They are not user input. It uses the first track, or the first route if there is no track. On an unreadable file or one with no points it throws `App\Exceptions\Trail\InvalidGpxException`, which renders as a 422 on `trace`. `php artisan trails:refresh-stats` recomputes them for every trail from the stored GPX.
- `GpxService::geojson()` serves `GET /trails/{id}/geojson`: the same line, simplified (a point every ≥ 10 m, 2 000 at most), with cumulative distances that skip the jump between track segments, like phpGPX's total. The controller caches it per trail and `updated_at`.
- `city` and `department` come from `GeocodingService::reverse()` (IGN Géoplateforme: cadastral parcel index first, address index as fallback). Store and update actions call it through `BaseTrailAction::locate()` **after** the transaction; it never throws (null on failure, logged). `php artisan trails:geocode` fills trails without a town (`--all` for every trail).
- Columns: `latitude`/`longitude` are `decimal(10,7)` and `distance` is `decimal(8,2)` (km), cast to floats on the model.
- **Trail running fields** (see `ign-map/docs/CONTEXTE-trail-running.md`): `technicity` replaced `difficulty` (the migration maps the old values with `TrailTechnicity::fromLegacyDifficulty`). Computed accessors `km_effort` (km + D+/100), `denivele_per_km` and `estimated_time` (minutes: `time_to_complete` if entered, otherwise km-effort × `Trail::DEFAULT_PACE_MIN_PER_KM_EFFORT` = 9). The race and fastpack rules are shared by the store and update requests through `Http/Requests/Trail/Concerns/TrailRunningRules`, whose `validated()` clears race/fastpack fields when their flag is off and casts km values to numbers. Multipart booleans are `"1"`/`"0"`.
- Reviews are not loaded by default: `TrailResource` prints `avis` only when the relation is loaded (`whenLoaded`) and `avis_count` when it was counted.
- The source of truth for the DB schema is `database/schema/mysql-schema.sql` plus later migrations. After adding a migration, regenerate it with `php artisan schema:dump`, then delete the `/*M!999999\- enable the sandbox mode */` first line that the container's MariaDB client writes (the MySQL client rejects it).

## Gotchas
- **Route parameter names must match controller argument names.** If they don't, implicit binding silently injects an empty model and no error is raised. Laravel singularizes resource names (`avis` → `{avi}`, `lists` → `{list}`), so `routes/api.php` pins them with `->parameters([...])`: `{avis}` and `{trailList}`. Do the same for any new resource whose singular form isn't the argument name.
- Reviews are nested with `->scoped()`: `{avis}` must belong to `{trail}` or the route 404s. The controller methods must type-hint `Trail $trail` before `Avis $avis` for the scoping to apply, and `Trail::childRouteBindingRelationshipName()` maps `avis` to the `avis()` relation (the default would pluralize it).
- The Sanctum route prefix is `api/sanctum` (`config/sanctum.php`) to match the SPA's `/api` base URL.
- Tests use the `ign_map_testing` database (forced in `phpunit.xml`). Create it before the first run. Stick to MySQL: the schema is loaded from the MySQL dump, and the history relies on MySQL-specific column changes.

## Planned refactors
These are in `REFACTOR_PLAN*.md`. Check them before you make structural changes, and tick items off as they are done.
- Rename `Avis` to `Review` and `denivele` to `elevation_gain` (backend and frontend together).
- Add a `GpxStats` readonly DTO (`app/DTOs/`) to replace the array that `GpxService` returns.
- `migration-symfony.md` is a feasibility study only. Don't act on it unless asked.
