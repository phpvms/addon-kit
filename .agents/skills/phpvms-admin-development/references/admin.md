# Admin integration

## Main panel

1. Put resources, pages, or widgets below the addon's mapped source directory in `Filament/Resources`, `Filament/Pages`, or `Filament/Widgets`.
2. Do not override `registerAdminFilamentPanel()` when these components belong in the main panel.
3. Follow adjacent phpvms Filament classes for navigation, forms, tables, authorization, and tests.

Core adds enabled addons without their own panel to the main panel and discovers those three directories at `app/Providers/Filament/AdminPanelProvider.php`.

## Dedicated panel

1. Override `registerAdminFilamentPanel(Panel $panel): Panel` in an addon provider. Core supplies `admin/{key}`, console chrome, component discovery, and the shared settings page.
2. Check `php artisan help addon:setup-filament` before using the command. Under the PR 2490 contract its only argument identifies the addon by registry ID, for example `acme/dispatch`; this was verified at `app/Console/Commands/ModuleSetupFilament.php` in revision `2c05bd50121d2c68b34f8ade09333113a9375629`.
3. Inspect generated output before keeping it. The checked registry-ID command uses the parsed namespace and source root at `app/Console/Commands/ModuleSetupFilament.php`; it generated and registered `Modules\AcmeDispatch\Providers\Filament\AdminPanelProvider`. An older generator can assume a global namespace or app layout. For incompatible output, create the provider manually and register its exact class.

The panel declaration contract is at `app/Contracts/Addons/AddonServiceProvider.php`.

## Settings and policies

1. If listed, read `php artisan help addon:make-settings` or `php artisan help addon:make-policy` and verify the target and output layout.
2. Otherwise create typed `AddonSettings` classes and return them from `registerSettings()`.
3. Put policies under `app/Policies`. Use `#[PolicyFor(Model::class)]` when a policy does not follow the addon's model-name convention.
4. Test authorization on direct requests and actions, not only navigation visibility.

Settings registration is defined at `app/Contracts/Addons/AddonServiceProvider.php`, and policy discovery starts at `app/Contracts/Addons/AddonServiceProvider.php`.

## phpvms 8 rules

1. Build screens with Filament. Do not use the 7.x `admin.app` layout or `addAdminLink()`; both are untested stubs.
2. Send messages with `Filament\Notifications\Notification`, as plain text.
3. Airport id columns are keys, not codes. Show `airport.icao`, or `dpt_icao`, `arr_icao`, `alt_icao` on a `Flight` or `Pirep`.
4. Authorize with policies and permissions, not `ability:` or `hasRole('admin')`.

See [Admin pages](https://docs.phpvms.net/extending/addons/admin-pages).
