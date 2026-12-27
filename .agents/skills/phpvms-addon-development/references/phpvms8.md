# phpvms 8 rules

Docs: https://docs.phpvms.net/extending.

## Pilot pages

[Pilot pages](https://docs.phpvms.net/extending/addons/pilot-pages) has a complete example.

1. The default theme, Airside, loads no Bootstrap, jQuery or select2. Use TallStackUI components with the `x-ts-` prefix (`<x-ts-card>`, `<x-ts-input>`, `<x-ts-select.styled searchable>`), Livewire and Alpine. Do not use Airside's internal `<x-vms::…>` components. The component API is in the [TallStackUI docs](https://tallstackui.com/docs); write `<x-ts-input>` where they write `<x-input>`.
2. A page view does `@extends('app')` and fills `@section('title')`, `@section('content')` and, for CSS, `@section('css')`.
3. Register Livewire components in `registerAppComponents()` with `Livewire::addNamespace()`.
4. Airside's CSS does not contain your classes. Ship a CSS file in `public/`, load it with `asset('storage/ext/<manifest name in lower case>/file.css')`, then run `php artisan addons:relink`.
5. After a redirect use `->with('success', '…')` or `->with('error', '…')`; in Livewire use the `Interactions` trait and `$this->toast()`. Messages are plain text. Do not include `flash::message`.

## Admin pages

Use Filament resources, pages and widgets, and `Notification` for messages. Do not use the 7.x `admin.app` layout or `addAdminLink()`. See [Admin pages](https://docs.phpvms.net/extending/addons/admin-pages).

## Data

1. Airport columns such as `dpt_airport_id` are keys, not codes. Show or send `dpt_icao`, `arr_icao`, `alt_icao` (`Flight`, `Pirep`) or `$airport->icao`.
2. Enums are native backed enums in `App\Enums`. Compare with the case, not with a number or text; use `->value` to store or print.
3. `flights.active` is now `flights.enabled`; `ref_model` is now `ref_model_type`.
4. The administrator role is `super_admin`. Check `can('access_admin')` or a permission.
5. `public_asset()` is deprecated; use `asset()`.
6. Every listener in `app/Listeners` and `app/Hooks` needs `#[AddonListener]`, or it is not registered.

## Never write phpvms 7 code

phpvms 8 keeps stubs for some 7.x code. They are incomplete and not tested. Never use them in new code, and replace them when you find them: `App\Contracts\Enum`, the `Module` facade, `module_path()`, `getAllowableSubfleets()`, `Database/migrations`, `ability:` and `@ability`, `flash()` and `Flash::`, `addAdminLink()`, `addFrontendLink()`. See [Upgrade from 7.x](https://docs.phpvms.net/extending/addons/upgrading).
