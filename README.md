# phpvms Addon Kit

A working phpvms 8 addon and a starting point for a new addon. The stock copy includes small examples for hooks, filters, gates, events, settings, and policies. Filament example code stays out of runtime registration until you choose to use it.

## Start a new addon

1. Clone or use this repository as a template.
2. Run `php configure.php` for guided setup.
3. For unattended setup, run `php configure.php --registry-id=acme/dispatch --name="Acme Dispatch" --description="Dispatch tools" --no-interaction`.
4. Review the generated identity, then commit it as your addon.

The registry ID is the exact `author/package` identity. The display name is separate. Setup updates the manifest, Composer package, namespace, alias, provider, and matching filenames together. It validates the full plan before writing and leaves `.git`, bundled skills, and unknown files alone.

## Test and package

1. Run `composer test`.
2. Run `composer build` to create a release ZIP under `build/`.
3. Inspect the ZIP before publishing. It contains the installable addon at the archive root and excludes development files, tests, CI, and bundled AI skills.

## Publish a release

1. Set `version` in `manifest.json`, then commit and push.
2. Push a matching tag, such as `git tag v1.1.0 && git push origin v1.1.0`. The release workflow tests the addon, builds the ZIP, and attaches it to a GitHub release.

## Install in phpvms

1. Extract the release ZIP to `storage/app/addons/<addon-directory>`.
2. Run `php artisan addons:cache`.
3. Enable the addon in Admin > Add-ons.
4. Run `php artisan addons:cache` again.
5. Restart long-running PHP workers.

## AI-assisted development

Codex can discover the five phpvms skills in `.agents/skills` from a clone. To install them into another project after this repository is hosted, run `npx skills add phpvms/addon-kit`. The skills also work as standalone installs; they do not require the kit to be present. To upgrade a phpvms 7 addon, use `phpvms-addon-upgrade`.
