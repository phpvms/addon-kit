# Searches

Run from the addon root and check every hit by hand. Add `-g '!vendor'` if the addon ships dependencies.

## Silent failures: run these first

```bash
# Listeners without #[AddonListener] are not registered; only a log warning says so.
# Add the attribute to each class. Register subscribers in registerEventListeners().
rg -n 'function handle\(|function subscribe\(|extends EventServiceProvider' -g '*.php' .

# These are enum cases now: a comparison with a number or text is always "not equal".
# Compare with the case; use ->value to store, print or use as an array key.
rg -n "(state|status|source|flight_type)\b.*(===?|!==?)\s*['\"0-9]" -g '*.php' .
rg -n 'in_array\(.*(state|status|source|flight_type)' -g '*.php' .

# The administrator role is super_admin, so these are false for the administrator.
# Use can('access_admin'), can:access_admin or @can('access_admin').
rg -n "hasRole\('admin'\)|role:admin|@role\('admin'\)" .
# The same in a query returns nobody: query the role super_admin, or filter users with can().
rg -n "'name',\s*'admin'" -g '*.php' .

# An airport id is a key, not an ICAO code. To show or send a code use dpt_icao,
# arr_icao, alt_icao (Flight, Pirep) or $airport->icao. Keep the id in queries.
rg -n '_airport_id|->airport_id|hub_id' .

# Cached objects and collections come back incomplete. Cache arrays or scalars.
rg -n 'Cache::|cache\(\)->' -g '*.php' .
```

## Removed: these stop with an error

```bash
# View and translation names. The default namespace is now the folder name in lower
# case; any other one must be declared (see step 3 in steps.md).
rg -no "['\"][\w-]+::[\w./-]+" -g '*.php' -g '!vendor' .
rg -n 'App\\Models\\Enums' .          # App\Enums\*; Days is App\Support\Days
rg -n "'active'|->active\b|\bactive =" -g '*.php' .  # flights.active is flights.enabled
rg -n 'ref_model\b' .                  # ref_model_type
rg -n '\->ability\(' .                 # $user->can(...)
rg -n 'App\\Repositories|Contracts\\Repository|pushCriteria|WhereCriteria' .  # query the model
rg -n 'PirepSource::' .                # PIREP field values take PirepFieldSource
rg -n 'unsignedDecimal' .              # decimal()->unsigned()
rg -n 'Form::|Html::' .                # plain HTML or the new components
rg -n "route\('admin\." .              # 7.x admin route names do not exist
rg -n 'route\(.*->(hub_id|airport_id|home|hub)\b' .  # route() throws on an empty parameter
rg -n 'App\\Models\\(Casts|Observers|Traits|GeoJson|Module)\b' .  # moved or removed
```

## Stubs and deprecated: they run, replace them anyway

```bash
rg -n 'App\\Contracts\\Enum\b' .       # a native backed enum
rg -n 'Nwidart' .                      # check_module() or App\Models\Addon
rg -n 'module_path\(' .                # __DIR__
rg -n 'getAllowableSubfleets' .        # $user->allowedSubfleets()->get()
ls -d Database 2>/dev/null             # database/migrations, same file names
rg -n 'addAdminLink|addFrontendLink|ModuleService' .  # Filament navigation; the owner adds pilot menu items
rg -n 'admin\.app' .                   # Filament
rg -n 'ability:|@ability' .            # permission:, role:, can: or @can
rg -n 'flash\(|Flash::|flash::message' .  # ->with('success'|'error', '…'), plain text
rg -n 'public_asset' .                 # asset()
```

## Pilot page leftovers

Airside loads no Bootstrap, jQuery or select2.

```bash
rg -n '\$\(|jQuery|select2|data-toggle|data-dismiss|class="[^"]*\b(btn|panel|col-md|form-control)\b' -g '*.blade.php' .
```
