# Rules for each step

## 1. manifest.json and composer.json

- Keep `module.json`, or use `manifest.json`. Add `registry_id` (`author/package`, permanent). Without it the addon is skipped.
- Keep `name` and `alias`. Views, settings, storage and assets can depend on them.
- `composer.json` is required: `name`, `type: phpvms-module`, `autoload.psr-4`. Move helper files from `module.json` `files` to `autoload.files`.
- List the providers in the manifest under `providers`. Delete providers from the list when you delete the class.

## 2. Folders and namespaces

- Keeping the flat layout is fine: `"Modules\\Name\\": "."`. Do not move classes without a reason.
- Rename `Database/migrations` to `database/migrations`, `Config/` to `config/`, `Resources/views/` to `resources/views/`, `Resources/lang/` to `lang/`, `Http/Routes/` or `Routes/` to `routes/`. Folder names are case sensitive.

## 3. Service provider

- Extend `App\Contracts\Addons\AddonServiceProvider`. `register()` and `boot()` are final: use `protected function onRegister(): void` and `onBoot()`.
- The base class loads config, routes, views, translations, migrations, commands, listeners, hooks and policies. Delete code that did this by hand, and delete the `RouteServiceProvider` and `EventServiceProvider`.
- The default view and translation namespace is the folder name in lower case. If the code uses another one (`name::view`, `trans('name::key')`), override `protected function addonNamespace(): string`, or load the second namespace in `onBoot()` with `loadTranslationsFrom()`.
- Config is merged under the file name. If the code reads `config('something.key')`, the file is `config/something.php`.

## 4. Routes and permissions

- Put routes in `routes/web.php` and `routes/api.php`. Name controllers by class, not by string.
- Pilot routes need `['web', 'auth']`. Keep route names and URLs.
- Protect every admin action with `can:`, `permission:` or a policy.

## 5. Listeners and hooks

- Event listeners stay in `Listeners/` and need `#[AddonListener]`. The event is read from the `handle()` parameter type.
- Page injection uses hooks in `Hooks/`; see https://docs.phpvms.net/extending/hooks/overview.

## 6. Models, enums and queries

- `public static array $rules` needs the `array` type.
- Enums are native backed enums. `(string) $pirep->status` throws; use `->value`.
- `AcarsUpdate::$acars` can be null.
- Outside production a lazy-loaded relation throws. Load relations with `with()`, also the ones a view or notification reads.

## 7. Migrations and settings

- Migrations must run on a fresh site and on an upgraded one. An upgraded site has the tables, the rows and the migration records, so keep the migration file names; a renamed file runs again.
- Guard with `Schema::hasTable()` or `hasColumn()`. Never drop or recreate a table that holds data. Do not edit what a migration that already ran did; add a new one.
- A migration that writes the 7.x `settings` table fails on a fresh site. Remove it and declare the values in an `AddonSettings` class returned by `registerSettings()`. No migration is needed for defaults. If an upgraded site holds a value the owner chose, ask the author how to carry it over.
- The addon's own settings table can stay as it is.

## 8. Pilot pages

- Keep `@extends('app')` and rebuild each such page with TallStackUI (`x-ts-` prefix), Livewire and Alpine. Do not use `<x-vms::…>`.
- After a redirect, `->with()` shows only `success` and `error`. `->with('warning', …)` or `->with('info', …)` shows nothing.
- Ship your own CSS in `public/` and load it with `asset('storage/ext/<manifest name in lower case>/file.css')`, then run `php artisan addons:relink`. Airside's CSS does not contain your classes.
- Inline scripts must not use `$` before the page has loaded; better use Alpine.
- Do not link from a pilot page to a 7.x admin route.

## 9. Admin pages

- Every `admin.app` view becomes a Filament resource or page in `Filament/`. Keep every action the old page had: list them from the old routes before you delete them.
- Filament allows a resource that has no policy: add a policy, or `canAccess()` on a page, so only the right admins get in.
- Messages use `Filament\Notifications\Notification`.
- phpvms 8 finds `Filament/{Resources,Pages,Widgets}` under the PSR-4 root without registration.

## 10. Jobs, cron, mail, API

- Cron events `CronFiveMinute` to `CronMonthly` still exist. Listeners need `#[AddonListener]`.
- Create folders before you write files under `storage/`.
- API resource classes in `App\Http\Resources` end in `Resource`.

## 11. Version and requirements

- Raise the version. In `manifest.json` or `module.json` set `"requirements": {"php": ">=8.4.1", "phpvms": ">=8.0"}`.
- Update the README: phpvms 8 only, and how to install.
