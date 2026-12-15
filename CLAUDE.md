# TrailMarker – Backend (Laravel API)

The API for ign-map. Read `../CLAUDE.md` for the cross-repo contract: endpoints, auth flow, response shapes.

## Stack
- Laravel 12 on PHP 8.2+, MySQL. This app still uses the **pre-Laravel-11 structure**: `app/Http/Kernel.php`, `app/Console/Kernel.php`, `RouteServiceProvider`, `AuthServiceProvider`. Register middleware and policies there, not in `bootstrap/app.php`.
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
routes/api.php            apiResource routes (+ require routes/auth.php)
Http/Requests/<Domain>/   Form Requests: validation (+ sometimes authorize())
Http/Controllers/         thin; inject Actions via constructor; authorize via policies
Actions/<Domain>/         business logic; one public execute(); wrap multi-step writes in DB::transaction
Services/                 wrappers around third-party libs (GpxService → phpGPX)
Http/Resources/           JSON shape (TrailResource, TrailListResource)
Policies/                 ownership checks (user_id === auth id); auto-discovered by name
Observers/TrailObserver   ONLY model-level cleanup side effects (delete files on trail delete)
Enums/<Domain>/           backed string enums, cast on models, validated with Rule::enum
```

### Conventions to follow
- **Controllers stay thin.** Put new write logic in an Action under `app/Actions/<Domain>/<Verb><Model>Action.php` with a single `execute(...)` method, injected through constructor property promotion (`private StoreFooAction $storeFooAction`).
- **Trail file handling** lives in `BaseTrailAction` (`handleTrace`, `handleImages`). Reuse it instead of duplicating storage code. Files go on the `public` disk: GPX in `traces/`, images in `traces/images/`.
- **Validation**: always use a Form Request in `app/Http/Requests/<Domain>/`. Name it `<Model>StoreRequest`/`<Model>UpdateRequest` (Trail, Avis) or `Store<Model>Request` (TrailList). Both patterns exist; match the domain you are in. Pass `$request->validated()` to actions, never `$request->all()`.
- **Authorization**: use policies (`$request->user()->can('update', $model)`). The existing style returns `response()->json(['message' => 'Unauthorized.'], 403)`. For new code, prefer `$this->authorize()` / `Gate::authorize()` (it throws a 403) or `authorize()` in the Form Request.
- **Responses**: return a Resource for entities. `JsonResource::withoutWrapping()` is global. Paginated `::collection($paginator)` still wraps in `data`. Use `response()->noContent()` for deletes. Any change to a Resource's shape is a breaking change for `ign-map/src/api/*/*.d.ts`, so update the TS types too.
- **Filtering and sorting** for list endpoints go through `QueryBuilder::for(...)->allowedFilters/allowedSorts/allowedIncludes`. Don't parse query params by hand. The bbox is the one exception: it is a plain `when(...)` clause.
- **Eager loading**: load what the Resource touches (`with(['images','avis'])`, `withAvg('avis','note')`). Watch for N+1: `TrailResource` reads `$this->user->id` and each `$avis->user`.
- **Style**: PSR-12 and Pint. Typed params, return types and properties everywhere. Every class and public method gets a PhpDoc with `@param`/`@return`.
- **Migrations**: add new migrations. Never edit old ones. Write a real `down()` (many existing migrations leave it empty, so don't copy that).
- **Tests**: Feature tests in `tests/Feature/<Domain>/`. Use `actingAs($user)`, `Storage::fake('public')` and `UploadedFile::fake()` for uploads. Today only the Breeze auth tests exist, and there is no Trail/Avis/List factory yet. Add the factories you need in `database/factories/`.

## Domain model
| Model | Table | Key fields | Relations |
|---|---|---|---|
| `User` | `users` | name, email, password | hasMany trails, avis, lists |
| `Trail` | `trails` | title (unique), description, trace (path), latitude, longitude (GPX start), distance (km), denivele (m), difficulty (enum), time_to_complete (min) | belongsTo user; hasMany images, avis; belongsToMany lists |
| `TrailImage` | `trail_images` | path; appended `url` | belongsTo trail |
| `Avis` (review) | `avis` | note (0–5), description | belongsTo user, trail |
| `TrailList` | `lists` | name (≤30) | belongsTo user; belongsToMany trails via `trail_lists(list_id, trail_id)` |

- `distance`, `denivele`, `latitude` and `longitude` are **computed from the GPX** by `GpxService::parse()` on store, and on update when a new trace is uploaded. They are not user input. `GpxService` returns `[]` on parse failure and logs the error.
- `Trail` has `$with = ['avis']`, so reviews always load.
- The source of truth for the DB schema is `database/schema/mysql-schema.sql` plus later migrations. The 2024 `create_trails` migration lists old difficulty values, which the schema dump overrides.

## Gotchas
- **Route parameter names must match controller argument names.** If they don't, implicit binding silently injects an empty model and no error is raised. Laravel singularizes resource names (`avis` → `{avi}`, `lists` → `{list}`), so `routes/api.php` pins them with `->parameters([...])`: `{avis}` and `{trailList}`. Do the same for any new resource whose singular form isn't the argument name.
- `TrailUpdateRequest::authorize()` does `Trail::find($this->route('trail'))`, which only works because `TrailController::update` takes a string id rather than a bound model. Change both together.
- The Sanctum route prefix is `api/sanctum` (`config/sanctum.php`) to match the SPA's `/api` base URL.
- Tests use the `ign_map_testing` database (forced in `phpunit.xml`). Create it before the first run. Sqlite won't work: the old migrations alone don't rebuild today's schema, which comes from the MySQL schema dump.

## Planned refactors
These are in `REFACTOR_PLAN*.md`. Check them before you make structural changes, and tick items off as they are done.
- Rename `Avis` to `Review` and `denivele` to `elevation_gain` (backend and frontend together).
- Add a `GpxStats` readonly DTO (`app/DTOs/`) to replace the array that `GpxService` returns.
- `migration-symfony.md` is a feasibility study only. Don't act on it unless asked.
