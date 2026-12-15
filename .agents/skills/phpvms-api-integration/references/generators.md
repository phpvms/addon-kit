# Scaffold API support

## Addon Kit checkout

1. Confirm the checkout contains both `configure.php` and `src/Kit/Configurator.php`.
2. When both `manifest.json` `registry_id` and `composer.json` `name` are `phpvms/addon-kit`, configure the current checkout in place before adding features:

```sh
php configure.php --registry-id=author/package --name="Display Name" --description="Description" --no-interaction
```

3. Do not run `addon:make`, copy another addon into the checkout, or create a nested addon directory.
4. When either identity has changed, treat the configured kit as the existing addon and use its exact `registry_id` with narrower generators.
5. When the kit files are absent, use the standalone generator steps below.

1. Run `php artisan list --raw | grep '^addon:'` and read the help for every command you plan to use.
2. For a new addon outside the kit only, create and discover the base first:

```sh
php artisan addon:make acme/dispatch "Acme Dispatch"
php artisan addons:cache
```

The command requires the persistent registry ID first and the display name second. Inspect the generated alias and preserve an existing addon's alias even when it differs from the registry ID or slug.

3. Before choosing a filter or gate hook, discover the installed points and trace the candidate to its dispatch site:

```sh
rg -n 'class .* extends (FilterHook|GateHook)' app/Hooks/Filters app/Hooks/Gates --glob '*.php'
rg -n 'FilterPirepDetailTabs|GatePlacingBid' app modules --glob '*.php' --glob '*.blade.php'
```

`FilterPirepDetailTabs` returns a replacement tab list; invalid results restore the previous value at `app/Features/Hooks/HookDispatcher.php:75`. `GatePlacingBid` receives user, flight, optional aircraft, and tour context; `PlaceBid` authorizes it at `app/Features/Bids/Actions/PlaceBid.php:59`, and the first denial wins. A gate hook is a runtime extension point. A policy maps a model to authorization methods; it does not listen to a gate hook.

For an enabled existing addon, inspect its actual source root rather than assuming `app/`:

```sh
rg -n "'(registry_id|namespace|path|autoload_path)'\s*=>" bootstrap/cache/addons.php
addon_path=/absolute/addon/path/from-the-cache
autoload_path=/absolute/autoload_path/from-the-cache
jq -r '.autoload["psr-4"] | to_entries[0] | [.key, .value] | @tsv' "$addon_path/composer.json"
rg -n 'extends (FilterListener|GateListener)' "$autoload_path/Hooks" --glob '*.php'
```

The cache contains enabled addons only at `app/Features/Addons/Support/BootCache.php:32`. The first PSR-4 value determines an app or root layout at `app/Features/Addons/Support/ManifestParser.php:273`.

4. Generate an event listener, filter hook, or model policy when the API feature needs one. There is no gate-hook generator at the verified revision; create a typed `GateListener` manually under the mapped `Hooks/` directory:

```sh
php artisan addon:make-listener acme/dispatch AddonInstalledListener 'App\Events\AddonInstalled'
php artisan addon:make-filter acme/dispatch ChangeTabs 'App\Hooks\Filters\FilterPirepDetailTabs'
php artisan addon:make-policy acme/dispatch UserPolicy 'App\Models\User'
```

5. For `addon:make`, pass the mandatory registry ID first and double-quote the display name. For every other generator, pass only the registry ID as the addon identifier, followed by the unchanged feature arguments. Single-quote PHP class names so the shell preserves backslashes.
6. For an existing addon, do not run `addon:make`. Read its exact `registry_id` from the manifest and pass that value to the narrower generators. Preserve the current manifest, alias, namespace, PSR-4 source root, route prefix, middleware, listener and policy conventions.
7. The checked registry-ID generators write to the parsed source root and add discovery attributes. Generated listeners, filters, and policies import the selected class as `Target`. That alias is a generated convention, not a requirement for manual code.
8. If a command is absent or incompatible, create an `#[AddonListener]` class below the existing `Listeners` or `Hooks` directory, or a `#[PolicyFor(Model::class)]` class below `Policies`.
9. Run `php artisan addons:cache` and restart long-running workers before testing registration.
