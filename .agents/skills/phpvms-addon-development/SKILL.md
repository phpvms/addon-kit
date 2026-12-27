---
name: phpvms-addon-development
description: Develop, package, validate, or troubleshoot phpvms 8-compatible addons. Use for manifests, PSR-4 layout, providers, hooks, listeners, settings, policies, installation, or release archives.
---

# Develop a phpvms 8 addon

Before any other prompt or scaffolding, reuse an explicit answer already given in the current work. If there is no answer, ask exactly:

> Are you creating a new addon or extending an existing one?

Carry that answer into every phpvms skill used for this work. Do not ask it again after the user has answered.

Before choosing a path, classify the workspace:

1. An Addon Kit checkout contains both `configure.php` and `src/Kit/Configurator.php`.
2. It is fresh only when both `manifest.json` `registry_id` and `composer.json` `name` are `phpvms/addon-kit`. For a new addon, configure this checkout in place from its root with `php configure.php --registry-id=author/package --name="Display Name" --description="Description" --no-interaction`. Never run `addon:make`, copy the minimal addon into it, or create a nested addon directory.
3. When those kit files exist but either identity has changed, treat the checkout as the existing addon, even if the user originally called it new.
4. When the kit files do not exist, keep the standalone new-addon and existing-addon paths below.

1. For a new addon, read [`references/start.md`](references/start.md). In a fresh Addon Kit checkout, configure the current checkout in place and do not scaffold or copy another addon. Outside a kit checkout, create the base addon first, then use the working app-layout example in [`assets/minimal-addon/`](assets/minimal-addon/).
2. For an existing addon, read [`references/start.md`](references/start.md), identify the exact target, inspect its manifest, Composer mapping, providers, and structure, and preserve them. Never scaffold another addon around it.
3. Before using a generator, inspect `php artisan list --raw` and `php artisan help <command>` on the target installation. Use the shown signature only. `addon:make` is for the new-addon path only.
4. Offer render hooks, filter hooks, gate hooks, and event listeners as optional feature steps. Discover the target hook and its dispatch site before generating or writing a listener. Read [`references/generators.md`](references/generators.md) for the tested commands and manual fallbacks.
5. Read [`references/create.md`](references/create.md) for layout and provider rules, [`references/integrate.md`](references/integrate.md) for hooks, listeners, settings, and policies, and [`references/package-validate.md`](references/package-validate.md) before release.

The PR 2490 registry-ID signatures and examples were verified at revision `2c05bd50121d2c68b34f8ade09333113a9375629`. Older installations can differ, so always inspect the target first.

Before you write pages or application code, read [`references/phpvms8.md`](references/phpvms8.md).

Do not copy namespaces, aliases, registry IDs, or provider class names unchanged. Keep one root namespace in the first Composer PSR-4 mapping, and make every declared provider resolvable below it.

When an applicable command is available, prefer it after reading its help. Otherwise use the manual paths in these references.
