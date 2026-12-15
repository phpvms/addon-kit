# Choose the starting path

## Addon Kit checkout

1. Confirm the checkout contains both `configure.php` and `src/Kit/Configurator.php`.
2. When both `manifest.json` `registry_id` and `composer.json` `name` are `phpvms/addon-kit`, this is a fresh kit. For a new addon, stay at its root and run:

```sh
php configure.php --registry-id=author/package --name="Display Name" --description="Description" --no-interaction
```

3. The command configures the current checkout in place. Do not run `addon:make`, copy another addon into it, or create an addon below it.
4. When either identity is no longer `phpvms/addon-kit`, the kit is configured. Follow the existing-addon path and preserve its identity and layout.
5. When the two kit files are absent, use the standalone paths below.

## New addon outside the kit

1. Run `php artisan list --raw` on the target installation and check for `addon:make`.
2. If present, read `php artisan help addon:make` and use only that signature. Under the PR 2490 contract, run `php artisan addon:make acme/dispatch "Acme Dispatch"`. Create the base addon before adding theme metadata or views.
3. If absent, create `manifest.json`, `composer.json`, and an addon provider manually. Map one root namespace to `app/` or `.` and list the exact provider class in the manifest.
4. Set the manifest type to `theme`, then add `theme.json` as described in `theme.md`.

## Existing addon

1. Identify the exact addon directory.
2. Inspect the manifest, first Composer PSR-4 mapping, providers, `theme.json`, `resources/views`, and asset build files.
3. Preserve the registry ID, alias, namespace, layout, provider placement, theme name, parent, rendering kind, data mode, and current build conventions.
4. Do not run `addon:make`. Under the PR 2490 contract, pass the manifest's exact `registry_id` to every narrower generator. Use one only when the target lists it and its help matches the existing layout; otherwise edit the existing theme manually.
