# Scaffold admin integration

## Addon Kit checkout

1. Confirm the checkout contains both `configure.php` and `src/Kit/Configurator.php`.
2. When both `manifest.json` `registry_id` and `composer.json` `name` are `phpvms/addon-kit`, configure the current checkout in place before adding features:

```sh
php configure.php --registry-id=author/package --name="Display Name" --description="Description" --no-interaction
```

3. Do not run `addon:make`, copy another addon into the checkout, or create a nested addon directory.
4. When either identity has changed, treat the configured kit as the existing addon and use its exact `registry_id` with narrower generators.
5. When the kit files are absent, use the standalone generator steps below.

1. Run `php artisan list --raw | grep '^addon:'` and read `php artisan help` for each command you plan to use.
2. For a new addon outside the kit only, create the base and discover it before adding admin code:

```sh
php artisan addon:make acme/dispatch "Acme Dispatch"
php artisan addons:cache
```

3. For a dedicated panel, run:

```sh
php artisan addon:setup-filament acme/dispatch
```

4. Choose a model policy for model authorization. A gate hook is different: it adds an allow or deny decision at a core dispatch site. Discover gate points and trace their calls before using one:

```sh
rg -n 'class .* extends GateHook' app/Hooks/Gates --glob '*.php'
rg -n 'GatePlacingBid' app modules --glob '*.php' --glob '*.blade.php'
```

`GatePlacingBid` carries the user, flight, optional aircraft, and tour flag at `app/Hooks/Gates/GatePlacingBid.php:19`. `PlaceBid` authorizes it before core bid checks at `app/Features/Bids/Actions/PlaceBid.php:59`. Its typed `GateListener::check()` returns allow or deny; the first denial wins. Policies live under the mapped `Policies/` directory and register through `Gate::policy`; gate listeners live under mapped `Hooks/` and use `#[AddonListener]`. There is no gate-hook generator at the verified revision.

5. For an enabled existing addon, inspect `registry_id`, `path`, `autoload_path`, and the first Composer PSR-4 mapping before adding either kind:

```sh
rg -n "'(registry_id|namespace|path|autoload_path)'\s*=>" bootstrap/cache/addons.php
addon_path=/absolute/addon/path/from-the-cache
autoload_path=/absolute/autoload_path/from-the-cache
jq -r '.autoload["psr-4"] | to_entries[0] | [.key, .value] | @tsv' "$addon_path/composer.json"
rg -n 'extends GateListener' "$autoload_path/Hooks" --glob '*.php'
```

The boot cache contains enabled addons only at `app/Features/Addons/Support/BootCache.php:32`; its `autoload_path` handles both app and root layouts.

6. For settings and a model policy, run only the applicable commands:

```sh
php artisan addon:make-settings acme/dispatch GeneralSettings
php artisan addon:make-policy acme/dispatch UserPolicy 'App\Models\User'
```

7. For `addon:make`, pass the mandatory registry ID first and double-quote the display name. For every other generator, pass only the registry ID as the addon identifier, followed by the unchanged feature arguments. Single-quote PHP class names so the shell preserves backslashes.
8. A dedicated panel uses the manifest alias as its default ID and `admin/{key}` path at `app/Contracts/Addons/AddonServiceProvider.php:480`, and the shared settings page uses the panel ID to find the addon at `app/Filament/Pages/AddonSettings.php:152`. Preserve an existing alias even when it differs from the registry ID or directory slug.
9. For an existing addon, do not run `addon:make`. Read its exact `registry_id` from the manifest and pass that value to `addon:setup-filament`, `addon:make-settings`, and `addon:make-policy`. Preserve its manifest, alias, namespace, first PSR-4 mapping, providers, panel ownership, and directory conventions.
10. The checked registry-ID `addon:setup-filament` writes to the parsed source root and namespace and adds its provider to the manifest at `app/Console/Commands/ModuleSetupFilament.php:19`. It generated `Modules\AcmeDispatch\Providers\Filament\AdminPanelProvider` for the example. Older installations can contain a generator that assumes a global namespace and app layout; inspect the generated file and manifest entry before keeping them.
11. The settings generator does not register its class. Return `\Modules\SkillDemo\Settings\GeneralSettings::class` from the addon provider's `registerSettings()` method. Policies are discovered after the cache is rebuilt. A generated policy imports its selected model as `Target`; that local alias is a convention, not a requirement for manual policies.
12. If a command is absent or incompatible, add the provider, settings class, policy, or gate listener manually below the existing mapped source root. Add the exact Filament provider to `manifest.json`; keep Composer package metadata consistent when editing it manually.
13. Run `php artisan addons:cache` and restart long-running workers after registration changes.
