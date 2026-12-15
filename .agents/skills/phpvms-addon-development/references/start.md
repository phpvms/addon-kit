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

1. Run `php artisan list --raw` on the target phpVMS installation and check for `addon:make`.
2. If help shows the PR 2490 contract, pass the mandatory registry ID first and display name second: `php artisan addon:make acme/dispatch "Acme Dispatch"`. Otherwise use the installed signature, not a command line from another revision.
3. If absent, create `manifest.json`, `composer.json`, and one provider manually. Use the app or root PSR-4 layout in `create.md`.
4. Confirm the manifest provider matches the Composer namespace before adding hooks, listeners, settings, policies, migrations, or UI.

## Existing addon

1. Identify the exact addon directory before changing files.
2. Inspect `manifest.json` or legacy `module.json`, the first Composer PSR-4 mapping, every declared provider, and the current directory conventions.
3. Preserve the registry ID, alias, namespace, layout, provider placement, and existing style unless the user explicitly requests a migration.
4. Do not run `addon:make`. Read the exact `registry_id` from the manifest. Under the PR 2490 contract, pass it to every narrower generator, including `addon:setup-filament`; do not pass the display name, alias, or directory. Use a generator only when target help and its output match the existing addon. Otherwise edit the existing addon manually.

Revision `2c05bd50121d2c68b34f8ade09333113a9375629` contains the verified registry-ID signatures for all seven commands. Treat the target installation's command list and help as authoritative.
