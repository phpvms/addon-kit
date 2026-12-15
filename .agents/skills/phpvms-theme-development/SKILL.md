---
name: phpvms-theme-development
description: Develop or extend phpVMS 8-compatible pilot themes. Use for theme manifests, Blade views, components, options, page sections, browser assets, packaging, or theme troubleshooting.
---

# Develop a phpVMS 8 theme

Before any other prompt or scaffolding, reuse an explicit answer already given in the current work. If there is no answer, ask exactly:

> Are you creating a new addon or extending an existing one?

Carry that answer into every phpVMS skill used for this work. Do not ask it again after the user has answered.

Before choosing a path, classify the workspace:

1. An Addon Kit checkout contains both `configure.php` and `src/Kit/Configurator.php`.
2. It is fresh only when both `manifest.json` `registry_id` and `composer.json` `name` are `phpvms/addon-kit`. For a new addon, configure this checkout in place from its root with `php configure.php --registry-id=author/package --name="Display Name" --description="Description" --no-interaction`. Never run `addon:make`, copy the minimal addon into it, or create a nested addon directory.
3. When those kit files exist but either identity has changed, treat the checkout as the existing addon, even if the user originally called it new.
4. When the kit files do not exist, keep the standalone new-addon and existing-addon paths below.

1. For a new addon, read [`references/start.md`](references/start.md) and complete the base addon before theme work. In a fresh Addon Kit checkout, configure the checkout in place. Outside a kit checkout, use `addon:make` only if the target installation lists it and its help confirms the invocation.
2. For an existing addon, identify and inspect the target first. Preserve its manifest identity, namespace, PSR-4 layout, providers, `theme.json`, view conventions, and build tooling. Never scaffold another addon around it.
3. Offer render hooks and filter hooks as optional integration steps. Read [`references/generators.md`](references/generators.md) for tested commands and [`references/theme.md`](references/theme.md) for theme metadata, provider methods, views, options, assets, packaging, and validation.
4. Before using `addon:make-hook` or another applicable generator, inspect `php artisan list --raw` and `php artisan help <command>`. Use the displayed signature only; use the manual path when the command is missing or incompatible.

The PR 2490 registry-ID signatures and examples were verified at revision `2c05bd50121d2c68b34f8ade09333113a9375629`. Older installations can differ, so always inspect the target first.
