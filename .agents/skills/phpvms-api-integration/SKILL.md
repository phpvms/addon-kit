---
name: phpvms-api-integration
description: Build or extend APIs in phpVMS 8-compatible addons. Use for addon API routes, controllers, authentication, scopes, policies, listeners, response contracts, tests, or API troubleshooting.
---

# Integrate a phpVMS 8 addon API

Before any other prompt or scaffolding, reuse an explicit answer already given in the current work. If there is no answer, ask exactly:

> Are you creating a new addon or extending an existing one?

Carry that answer into every phpVMS skill used for this work. Do not ask it again after the user has answered.

Before choosing a path, classify the workspace:

1. An Addon Kit checkout contains both `configure.php` and `src/Kit/Configurator.php`.
2. It is fresh only when both `manifest.json` `registry_id` and `composer.json` `name` are `phpvms/addon-kit`. For a new addon, configure this checkout in place from its root with `php configure.php --registry-id=author/package --name="Display Name" --description="Description" --no-interaction`. Never run `addon:make`, copy the minimal addon into it, or create a nested addon directory.
3. When those kit files exist but either identity has changed, treat the checkout as the existing addon, even if the user originally called it new.
4. When the kit files do not exist, keep the standalone new-addon and existing-addon paths below.

1. For a new addon, read [`references/start.md`](references/start.md) and complete the base addon before adding API routes. In a fresh Addon Kit checkout, configure the checkout in place. Outside a kit checkout, use `addon:make` only when the target installation lists it and its help confirms the invocation.
2. For an existing addon, inspect the exact target, current routes, namespace, PSR-4 layout, providers, authentication, scopes, policies, listeners, and response conventions. Preserve them and do not scaffold another addon.
3. Offer event listeners, filter hooks, and gate hooks as optional integration steps. Discover a hook and its dispatch site before choosing it. Read [`references/generators.md`](references/generators.md) for tested commands and [`references/api.md`](references/api.md) before defining the route prefix, middleware, authorization, controller, or response contract.
4. Inspect `php artisan list --raw` and command help before using `addon:make-listener` or `addon:make-policy`. Use only verified signatures and use the manual paths when a command is missing or incompatible.

The PR 2490 registry-ID signatures and examples were verified at revision `2c05bd50121d2c68b34f8ade09333113a9375629`. Older installations can differ, so always inspect the target first.
