# Scaffold with the installed core

## Addon Kit checkout

1. Confirm the checkout contains both `configure.php` and `src/Kit/Configurator.php`.
2. When both `manifest.json` `registry_id` and `composer.json` `name` are `phpvms/addon-kit`, configure the current checkout in place before adding features:

```sh
php configure.php --registry-id=author/package --name="Display Name" --description="Description" --no-interaction
```

3. Do not run `addon:make`, copy another addon into the checkout, or create a nested addon directory.
4. When either identity has changed, treat the configured kit as the existing addon and use its exact `registry_id` with narrower generators.
5. When the kit files are absent, use the standalone generator steps below.

## Detect support

1. Run `php artisan list --raw | grep '^addon:'` in the target phpVMS installation.
2. Run `php artisan help <command>` for every command you plan to use.
3. Use the installed signature. The registry-ID contract below was verified at revision `2c05bd50121d2c68b34f8ade09333113a9375629`.
4. Pass a registry ID in `vendor/addon` form. Double-quote a display name that contains spaces. Put PHP class names in single quotes so the shell preserves each backslash.

## New addon outside the kit

Run the base generator only for a new addon:

```sh
php artisan addon:make acme/dispatch "Acme Dispatch"
php artisan addons:cache
```

The first command creates `storage/app/addons/acme-dispatch` with display name `Acme Dispatch`, alias `acme-dispatch`, registry ID and Composer package name `acme/dispatch`, namespace `Modules\AcmeDispatch`, an `app/` PSR-4 layout, and a provider. The registry ID is persistent identity; the display name is a label. Preserve an existing alias because it is not a replacement for the registry ID. The cache command makes the disabled addon visible to the narrower generators. Enable it in Admin > Add-ons and rebuild the cache before testing runtime registration.

Discover the hook point and its dispatch site before choosing a hook generator; see [`integrate.md`](integrate.md). Then use only the generators needed by the feature:

```sh
php artisan addon:setup-filament acme/dispatch
php artisan addon:make-hook acme/dispatch ShowDetails 'App\Hooks\Slots\SlotPirepDetail'
php artisan addon:make-filter acme/dispatch ChangeTabs 'App\Hooks\Filters\FilterPirepDetailTabs'
php artisan addon:make-listener acme/dispatch AddonInstalledListener 'App\Events\AddonInstalled'
php artisan addon:make-settings acme/dispatch GeneralSettings
php artisan addon:make-policy acme/dispatch UserPolicy 'App\Models\User'
```

The hook target must extend `RenderHook`, the filter target must extend `FilterHook`, and the policy target must extend the Laravel model base. The listener event only needs to be an existing class. Generated hooks, listeners, and policies import the selected class as `Target` and use that local name in the method type or `#[PolicyFor]`. `Target` is a generated-code convention, not a required alias; manual code can import the concrete class name or use a fully qualified name. The checked signatures are defined at `app/Console/Commands/AddonMake.php:19`, `app/Console/Commands/AddonMakeHook.php:13`, and the adjacent generator command classes. The current target imports are in `resources/stubs/addons/render-listener.stub:9`, `resources/stubs/addons/filter-listener.stub:9`, `resources/stubs/addons/event-listener.stub:8`, and `resources/stubs/addons/policy.stub:8`.

## Existing addon

1. Do not run `addon:make`.
2. Read `registry_id` from the existing manifest and pass that exact value to every narrower generator, including `addon:setup-filament`.
3. Preserve the existing alias. It can differ from the directory slug. When the provider uses the default panel key, changing the alias changes the dedicated Filament panel's ID, `admin/{key}` path, access permission, and settings-page lookup.
4. Inspect the first Composer PSR-4 mapping and the manifest provider list before running a narrower generator.
5. Keep generated output only when it uses the existing namespace and mapped source directory.
6. If a command is missing, rejects the existing layout, or targets the wrong path, create the class manually under the mapped `Hooks`, `Listeners`, `Settings`, `Policies`, or `Providers/Filament` directory.

The checked registry-ID generator resolves the existing addon by exact registry ID at `app/Console/Commands/AddonGeneratorCommand.php:25` and writes below the parsed PSR-4 source root at `app/Console/Commands/AddonGeneratorCommand.php:95`. This supports both `app/` and root layouts.

## Registration checks

1. Hook, filter, listener, and policy classes carry discovery attributes and are found after `php artisan addons:cache`.
2. `addon:setup-filament` adds the generated provider to `manifest.json`. Confirm the exact class before rebuilding the cache.
3. A dedicated Filament panel defaults its key to the manifest alias at `app/Contracts/Addons/AddonServiceProvider.php:480`. The shared settings page resolves the addon from that panel ID at `app/Filament/Pages/AddonSettings.php:152`.
4. `addon:make-settings` creates the class but does not register it. Add it to the addon provider:

```php
public function registerSettings(): array
{
    return [\Modules\SkillDemo\Settings\GeneralSettings::class];
}
```

5. Rebuild the cache and restart long-running workers after changing generated or registered classes.

The settings command prints the manual registration step at `app/Console/Commands/AddonMakeSettings.php:28`. Discovery scans hooks, listeners, and policies at `app/Contracts/Addons/AddonServiceProvider.php:1062`.
