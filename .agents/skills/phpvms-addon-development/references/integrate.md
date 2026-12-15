# Add application behavior

## Conventional resources

The addon base provider loads existing conventional paths. Add only what the feature uses.

| Need | Path |
| --- | --- |
| Configuration | `config/<unique-key>.php` |
| Web or console routes | `routes/web.php`, `routes/console.php` |
| Blade views | `resources/views/` |
| Translations | `lang/<locale>/` |
| Migrations | `database/migrations/` |
| Seeders | `database/seeders/` |
| Commands | `app/Console/Commands/` |
| Application event listeners | `app/Listeners/` |
| Hook listeners | `app/Hooks/` |
| Policies | `app/Policies/` |

These paths are defined in `app/Contracts/Addons/AddonServiceProvider.php:64`. Use a unique config filename because files are merged by basename; see `app/Contracts/Addons/AddonServiceProvider.php:883`.

## Settings

1. Extend `App\Contracts\Addons\AddonSettings`.
2. Define typed public properties with defaults.
3. Use `#[SettingField]` for the operator-facing label, description, or hidden state.
4. Return the settings class from the provider's `registerSettings()` method.
5. Read a setting with `addon_setting('<manifest alias>', '<property>')` or resolve the settings class from the container.

The example's `HelloWorldSettings` uses the current API. The base class stores sections under the registry ID and needs no migration for default values. See `app/Contracts/Addons/AddonSettings.php:13` and `app/Contracts/Addons/AddonServiceProvider.php:369`.

## Hooks

Discover targets in the exact phpVMS checkout before choosing one:

```sh
rg -n 'class .* extends (FilterHook|GateHook|RenderHook)' app/Hooks/Filters app/Hooks/Gates app/Hooks/Slots --glob '*.php'
rg -n 'FilterPirepDetailTabs|GatePlacingBid|SlotPirepDetail' app modules --glob '*.php' --glob '*.blade.php'
```

The first command searches the core point directories. The second traces three real points from declaration to dispatch. Read the chosen point's constructor, public context, `accepts()` method, and dispatch call before writing a listener.

1. `FilterPirepDetailTabs` carries a `Pirep` and a list of `PirepDetailTab`. `Hooks::filter()` runs it in `modules/phpvms-airside-theme/resources/views/pireps/show.blade.php:6`; return the replacement list. Invalid results restore the previous list at `app/Features/Hooks/HookDispatcher.php:75`.
2. `GatePlacingBid` carries the user, flight, optional aircraft, and tour flag. `PlaceBid` calls and authorizes it before core bid checks at `app/Features/Bids/Actions/PlaceBid.php:59`. A gate listener's `check()` returns `$hook->allow()` or `$hook->deny(...)`; the first denial stops later listeners at `app/Features/Hooks/HookDispatcher.php:109`.
3. `SlotPirepDetail` carries the current PIREP and is rendered at `modules/phpvms-airside-theme/resources/views/pireps/show.blade.php:22`. A render listener's `render(): void` mutates the fill list with `add()`, `replace()`, or `remove()`; return values are ignored at `app/Features/Hooks/RenderHook.php:9`.

Hook point classes define the contract. Addon hook listeners implement it under the addon's mapped `Hooks/` directory, use `#[AddonListener]`, and extend `FilterListener`, `GateListener`, or `RenderListener`. Gate hooks add a runtime allow or deny decision at a named dispatch site. Policies map model classes to authorization methods through `Gate::policy`; they are not gate-hook listeners. Core documents and scans these separate directories at `app/Contracts/Addons/AddonServiceProvider.php:84`.

To inspect enabled addons, first read the enabled-only boot cache. It records each registry ID, physical addon path, namespace, and absolute Composer autoload path:

```sh
rg -n "'(registry_id|namespace|path|autoload_path)'\s*=>" bootstrap/cache/addons.php
addon_path=/absolute/addon/path/from-the-cache
autoload_path=/absolute/autoload_path/from-the-cache
jq -r '.autoload["psr-4"] | to_entries[0] | [.key, .value] | @tsv' "$addon_path/composer.json"
rg -n 'class .* extends (FilterHook|GateHook|RenderHook)' "$autoload_path" --glob '*.php'
rg -n 'extends (FilterListener|GateListener|RenderListener)' "$autoload_path/Hooks" --glob '*.php'
```

The first PSR-4 entry is authoritative. A value of `app` or `app/...` is an app layout; `.` or an empty value is a root layout. For example, `modules/phpvms-addon-manager/composer.json:13` maps its namespace to `app`, while `modules/phpvms-awards/composer.json:17` maps its namespace to `.`. Use `autoload_path` from the cache instead of assuming either. The boot cache contains enabled addons only at `app/Features/Addons/Support/BootCache.php:32`; filesystem candidates under `storage/app/addons` or `modules` are not proof that they are enabled. Rebuild a missing or stale cache before using it for this lookup.

## Generators and policies

1. Check the target for `addon:make-hook`, `addon:make-filter`, `addon:make-listener`, `addon:make-settings`, and `addon:make-policy`.
2. For each available command, read its help and verify its target addon, output path, and namespace before running it.
3. If a command is absent or incompatible with the existing layout, add the class manually under `app/Hooks`, `app/Listeners`, `app/Settings`, or `app/Policies`.
4. Policies under `app/Policies` are auto-discovered. Use `#[PolicyFor(Model::class)]` when the policy name does not match an addon model.

Policy discovery is part of the same scan at `app/Contracts/Addons/AddonServiceProvider.php:1062`.
