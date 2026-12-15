# Create the addon

In a fresh Addon Kit checkout, run `php configure.php --registry-id=author/package --name="Display Name" --description="Description" --no-interaction` at the checkout root instead of using the manual steps below. Do not copy `assets/minimal-addon/` into a kit checkout or create a nested addon. Treat a configured kit as the existing addon. The manual steps remain the standalone fallback when there is no kit checkout.

## Minimal files

1. Copy `assets/minimal-addon/` to a new directory.
2. Change the Composer package name, manifest identity, namespace, provider class, and PHP namespaces together.
3. Keep `manifest.json` and `composer.json` at the addon root.
4. Keep `registry_id` stable in `author/addon` form. Treat it as persistent identity, not a display label.
5. Keep an existing `alias` stable. Do not change it merely to match the registry ID accepted by the new command contract. Existing aliases can differ from the directory slug and registry ID; the `ownership` test fixture uses alias `own` at `tests/fixtures/Addons/ownership/manifest.json:5`.
6. Set `bundled: true` only for an addon shipped as part of phpVMS itself. A normal dropped-in addon is discovered disabled.

The current parser looks for `manifest.json` first and then legacy `module.json`. It requires a manifest and `composer.json`. It takes the namespace and class directory from the first Composer PSR-4 mapping. See `app/Features/Addons/Support/ManifestParser.php:29` and `app/Features/Addons/Support/ManifestParser.php:230` in the checked core revision.

## PSR-4 layouts

| Layout | Composer mapping | Provider path | Provider class |
| --- | --- | --- | --- |
| App | `"Example\\HelloWorld\\": "app/"` | `app/Providers/HelloWorldServiceProvider.php` | `Example\HelloWorld\Providers\HelloWorldServiceProvider` |
| Root | `"Example\\HelloWorld\\": "."` | `Providers/HelloWorldServiceProvider.php` | `Example\HelloWorld\Providers\HelloWorldServiceProvider` |

Use one layout. Do not add `app` to the PHP namespace in the app layout. Conventional resources such as `config/`, `routes/`, `database/`, `resources/`, and `lang/` stay at the addon root in both layouts.

## Provider registration

1. Extend `App\Contracts\Addons\AddonServiceProvider`.
2. Put the exact fully qualified provider class in `manifest.json` under `providers`.
3. Put the same class under `extra.laravel.providers` in `composer.json`. This keeps the package metadata consistent with the manifest.
4. Put container bindings in `onRegister()` and boot-time integration in `onBoot()`. Leave both out when they are not needed.

The runtime loader registers the first PSR-4 mapping, loads Composer `autoload.files`, checks that each manifest provider extends the addon base provider, and then registers it. See `app/Features/Addons/AddonAutoLoader.php:55` and `app/Features/Addons/AddonAutoLoader.php:173`.

## Safe manual Filament path

Create a provider below the same PSR-4 root. Add its exact class to both provider lists. Override `registerAdminFilamentPanel(Panel $panel): Panel` only when the addon needs its own panel. Put main-panel components in `Filament/Pages`, `Filament/Resources`, or `Filament/Widgets` below the mapped source directory.

The checked registry-ID `addon:setup-filament` uses the parsed addon namespace and the shared generator writes below the parsed PSR-4 source root. See `app/Console/Commands/ModuleSetupFilament.php:19` and `app/Console/Commands/AddonGeneratorCommand.php:95`. On an older installation, inspect generated namespaces and paths; use the manual path when they do not match the existing addon.
