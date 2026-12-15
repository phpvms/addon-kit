# Scaffold theme support

## Addon Kit checkout

1. Confirm the checkout contains both `configure.php` and `src/Kit/Configurator.php`.
2. When both `manifest.json` `registry_id` and `composer.json` `name` are `phpvms/addon-kit`, configure the current checkout in place before adding features:

```sh
php configure.php --registry-id=author/package --name="Display Name" --description="Description" --no-interaction
```

3. Do not run `addon:make`, copy another addon into the checkout, or create a nested addon directory.
4. When either identity has changed, treat the configured kit as the existing addon and use its exact `registry_id` with narrower generators.
5. When the kit files are absent, use the standalone generator steps below.

1. Run `php artisan list --raw | grep '^addon:'` and read command help before scaffolding.
2. For a new theme addon outside the kit only, create and discover the base first:

```sh
php artisan addon:make acme/dispatch "Acme Dispatch"
php artisan addons:cache
```

The command requires the persistent registry ID first and the display name second. Inspect the generated alias and preserve an existing theme's alias even when it differs from the registry ID or slug.

3. Change the generated manifest type to `theme`, add `theme.json`, and follow `theme.md` before adding theme behavior.
4. Before choosing a render or filter target, search the installed core and trace the candidate to its dispatch site:

```sh
rg -n 'class .* extends (FilterHook|RenderHook)' app/Hooks/Filters app/Hooks/Slots --glob '*.php'
rg -n 'FilterPirepDetailTabs|SlotPirepDetail' app modules --glob '*.php' --glob '*.blade.php'
```

`FilterPirepDetailTabs` receives the PIREP and current tab list at `app/Hooks/Filters/FilterPirepDetailTabs.php:25`; its listener returns the replacement list. `SlotPirepDetail` receives the PIREP at `app/Hooks/Slots/SlotPirepDetail.php:14`; its listener returns `void` and adds, replaces, or removes fills. Their Airside dispatch sites are `modules/phpvms-airside-theme/resources/views/pireps/show.blade.php:6` and `modules/phpvms-airside-theme/resources/views/pireps/show.blade.php:22`. Verify the constructor, return contract, and page context in the target revision.

5. For an enabled existing addon, obtain its physical `path` and absolute `autoload_path` from `bootstrap/cache/addons.php`, then inspect its first Composer mapping and hook listeners without assuming an app layout:

```sh
rg -n "'(registry_id|namespace|path|autoload_path)'\s*=>" bootstrap/cache/addons.php
addon_path=/absolute/addon/path/from-the-cache
autoload_path=/absolute/autoload_path/from-the-cache
jq -r '.autoload["psr-4"] | to_entries[0] | [.key, .value] | @tsv' "$addon_path/composer.json"
rg -n 'extends (FilterListener|RenderListener)' "$autoload_path/Hooks" --glob '*.php'
```

The boot cache contains enabled addons only. The first PSR-4 value determines an `app` or root layout at `app/Features/Addons/Support/ManifestParser.php:273`.

6. When the theme needs a render or filter hook, run the applicable command:

```sh
php artisan addon:make-hook acme/dispatch ShowDetails 'App\Hooks\Slots\SlotPirepDetail'
php artisan addon:make-filter acme/dispatch ChangeTabs 'App\Hooks\Filters\FilterPirepDetailTabs'
```

7. For `addon:make`, pass the mandatory registry ID first and double-quote the display name. For every other generator, pass only the registry ID as the addon identifier, followed by the unchanged feature arguments. Single-quote the PHP class so the shell preserves backslashes.
8. For an existing theme, do not run `addon:make`. Read its exact `registry_id` from the manifest and pass that value to narrower generators. Preserve its manifest identity, alias, namespace, first PSR-4 mapping, providers, theme metadata, and build conventions.
9. The checked registry-ID commands require an existing matching hook class and write an attributed listener below the parsed source root. Generated listeners import the selected hook class as `Target`; that alias is a generated convention, not a requirement for manual listeners.
10. If a command is absent or incompatible, add an `#[AddonListener]` class below the existing mapped `Hooks` directory and extend the matching listener base manually.
11. Run `php artisan addons:cache` and restart long-running workers before testing the hook.
