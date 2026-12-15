# Package, install, and validate

## Package

1. Build browser assets first.
2. Exclude development-only files such as `.git/`, `node_modules/`, tests, and local environment files.
3. Keep `manifest.json`, `composer.json`, and the mapped source directory at the ZIP root. Zip the directory contents, not the containing directory.
4. Inspect the result with `unzip -Z1 addon.zip`.
5. Check that no archive path begins with an extra top-level directory.

Example from the addon root:

```bash
zip -r ../hello-world-1.0.0.zip . \
  -x '.git/*' 'node_modules/*' 'tests/*' '.env*' '*.zip'
unzip -Z1 ../hello-world-1.0.0.zip
```

## Static validation

Run these from the addon root:

```bash
jq -e . manifest.json composer.json >/dev/null
composer validate --strict --no-check-publish
php -l app/Providers/HelloWorldServiceProvider.php
php -l app/Settings/HelloWorldSettings.php
php -l app/Hooks/HelloWorldPirepDetail.php
```

Validate `manifest.json` against the URL in its `$schema` field. On a phpVMS checkout, a discovery run also validates it with the cached schema and skips invalid manifests; see `app/Features/Addons/Services/AddonDiscoveryService.php:470`.

## Safe manual install

Use a disposable phpVMS instance for the first load test.

1. Extract the archive to `storage/app/addons/<directory>`.
2. Run `php artisan addons:cache` to discover it and rebuild the boot cache.
3. Enable the addon in the phpVMS addon manager. A normal newly discovered addon starts disabled.
4. Run `php artisan addons:cache` again.
5. Start a new PHP process. Confirm that `app()->providerIsLoaded(Example\HelloWorld\Providers\HelloWorldServiceProvider::class)` returns `true`.
6. Resolve `Example\HelloWorld\Settings\HelloWorldSettings` from the container.
7. Open a PIREP detail page and confirm the example hook output appears.
8. Run `php artisan addons:relink` when the addon ships public assets.

Discovery inserts normal dropped-in addons disabled and writes only enabled addons to the boot cache. See `app/Features/Addons/Services/AddonDiscoveryService.php:25` and `app/Features/Addons/Models/AddonManifest.php:75`.

## Troubleshooting

1. **Not discovered:** Confirm the directory is directly below `storage/app/addons/`, both root JSON files parse, and the manifest matches its schema. Read the application log from the discovery run.
2. **Discovered but provider absent:** Confirm the addon is enabled, rebuild the addon cache, and test in a new process. Compare the manifest provider to `class_exists()` and the first Composer PSR-4 mapping.
3. **Class not found:** Confirm the namespace prefix ends in `\\`, the directory value is correct, letter case matches disk, and the class namespace does not contain an extra `app` segment.
4. **Hook ignored:** Confirm the listener is under `app/Hooks/`, has `#[AddonListener]`, extends the matching listener base, and type-hints a hook that exists in the installed core.
5. **Settings page empty:** Confirm every class returned by `registerSettings()` extends `AddonSettings` and its properties are typed and public.
6. **Generated Filament provider missing:** Compare the generated namespace and source path with the addon's first PSR-4 mapping and manifest provider. On older cores, replace incompatible output with the manual layout in `references/create.md`.
7. **Assets return 404:** Build them, put them under `public/`, run `php artisan addons:relink`, and confirm the host's normal `public/storage` link exists.
