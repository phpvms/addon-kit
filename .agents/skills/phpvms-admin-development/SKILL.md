---
name: phpvms-admin-development
description: Develop or extend phpVMS 8-compatible addon administration with Filament. Use for main-panel resources, pages, widgets, dedicated addon panels, settings, policies, navigation, or admin troubleshooting.
---

# Develop phpVMS 8 addon administration

Before any other prompt or scaffolding, reuse an explicit answer already given in the current work. If there is no answer, ask exactly:

> Are you creating a new addon or extending an existing one?

Carry that answer into every phpVMS skill used for this work. Do not ask it again after the user has answered.

Before choosing a path, classify the workspace:

1. An Addon Kit checkout contains both `configure.php` and `src/Kit/Configurator.php`.
2. It is fresh only when both `manifest.json` `registry_id` and `composer.json` `name` are `phpvms/addon-kit`. For a new addon, configure this checkout in place from its root with `php configure.php --registry-id=author/package --name="Display Name" --description="Description" --no-interaction`. Never run `addon:make`, copy the minimal addon into it, or create a nested addon directory.
3. When those kit files exist but either identity has changed, treat the checkout as the existing addon, even if the user originally called it new.
4. When the kit files do not exist, keep the standalone new-addon and existing-addon paths below.

1. For a new addon, read [`references/start.md`](references/start.md) and complete the base addon before adding Filament classes. In a fresh Addon Kit checkout, configure the checkout in place. Outside a kit checkout, use `addon:make` only when the target installation lists it and its help confirms the invocation.
2. For an existing addon, inspect the exact target, current panel ownership, namespace, PSR-4 layout, providers, Filament directories, settings, and authorization conventions. Preserve them and do not scaffold another addon.
3. Read [`references/generators.md`](references/generators.md) for tested commands and the gate-hook versus policy boundary, and [`references/admin.md`](references/admin.md) before choosing main-panel integration or a dedicated panel.
4. Inspect `php artisan list --raw` and `php artisan help` for `addon:setup-filament`, `addon:make-settings`, and `addon:make-policy`. Use only verified signatures and fall back to the manual paths when output would not match the addon.

The PR 2490 registry-ID signatures and examples were verified at revision `2c05bd50121d2c68b34f8ade09333113a9375629`. Older installations can omit commands or contain an older Filament generator, so inspect the target and generated output.
