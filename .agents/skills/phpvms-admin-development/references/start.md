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

1. Check `php artisan list --raw` for `addon:make` and read its help if present.
2. Use it only for a new addon and only with the displayed signature. Under the PR 2490 contract, run `php artisan addon:make acme/dispatch "Acme Dispatch"`. If absent, manually create a manifest, Composer PSR-4 mapping, and provider before adding admin classes.
3. Decide whether the addon contributes to the main phpVMS admin panel or owns a separate panel.
4. Check `addon:setup-filament` and its help only when creating a dedicated panel. Inspect every generated namespace, path, and provider entry before keeping it.

## Existing addon

1. Identify the exact addon and inspect its manifest, Composer mapping, providers, `Filament` directories, settings classes, policies, and current panel registration.
2. Preserve its registry ID, alias, namespace, layout, panel ownership, paths, and conventions.
3. Do not run `addon:make`.
4. Under the PR 2490 contract, pass the manifest's exact `registry_id` to `addon:setup-filament`, `addon:make-settings`, or `addon:make-policy`. Use a command only when the target lists it, its help is understood, and its output matches the existing layout. Otherwise edit the existing addon manually.
