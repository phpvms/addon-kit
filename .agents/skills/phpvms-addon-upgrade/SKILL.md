---
name: phpvms-addon-upgrade
description: Use when asked to upgrade, port, migrate or fix a phpvms 7 addon or module for phpvms 8, or when an old module (module.json, Nwidart, admin.app views, addAdminLink, App\Models\Enums, Repositories) fails to install, load or run on phpvms 8.
---

# Upgrade a phpvms 7 addon to phpvms 8

The dangerous failures are silent: the addon enables, pages load, and the logic is wrong. Search for every problem; do not wait for an error.

**phpvms 7 code that still runs is not done.** phpvms 8 keeps some 7.x functions as stubs. They are incomplete and not tested. Replace every one. The upgrade is not finished while a search in [`references/searches.md`](references/searches.md) still finds one.

Never edit or drop the site's data to make a step pass.

## 1. Look first

Write down, from the code: the phpvms 7 version it targets, what it does, every page (pilot and admin), its own tables, event listeners, cron work, ACARS or API use, settings, and mail or webhooks. This list is the test list in step 4.

Check `git status`. If the addon is not a git repository, run `git init` and commit the original. Commit after each step below; steps 1 to 3 only work together, so commit them as one.

Stop and ask the author when:

- code is encrypted, obfuscated or needs a license key;
- phpvms 8 already has the feature, so porting may be the wrong work;
- there is no `registry_id` yet: it is permanent, so the author chooses it;
- a change would lose stored data, or what a page or number should do is not clear from the code.

## 2. Search

Run all searches in [`references/searches.md`](references/searches.md) before editing, and keep the hit list.

## 3. Change, in this order

[`references/steps.md`](references/steps.md) has the rules for each step.

1. `manifest.json` and `composer.json`
2. Folders and namespaces
3. Service provider
4. Routes and permissions
5. Listeners and hooks
6. Models, enums and queries
7. Migrations and settings
8. Pilot pages (TallStackUI)
9. Admin pages (Filament)
10. Jobs, cron, mail, API
11. Version and requirements

For a full guide see https://docs.phpvms.net/extending/addons/upgrading. For how to write the new pages use the `phpvms-addon-development` skill if it is installed, or https://docs.phpvms.net/extending/addons/pilot-pages and https://docs.phpvms.net/extending/addons/admin-pages.

## 4. Test

Use a disposable phpvms 8 site, never a live one. Test twice: on a fresh site, and on a copy of an upgraded site that already has the addon's tables and rows.

1. Put the addon in `storage/app/addons/`, run `php artisan addons:cache`, enable it in **Add-ons → Installed**, then run `php artisan addons:cache` again.
2. On the upgraded copy, count the addon's rows before and after. Change one editable value first and confirm that it survives.
3. Open every page as a pilot and as an admin, and submit every form. A pilot must get 403 on each admin page. Use an airport whose id differs from its ICAO code, or wrong codes stay hidden.
4. File a PIREP, accept one and reject one.
5. Run every cron job the addon hooks into, for example `php artisan tinker --execute "event(new App\Events\CronHourly())"`.
6. Read `storage/logs/` for errors and warnings. A warning about `#[AddonListener]` or a skipped or disabled addon is a failure.
7. Run the searches again. Test on the database engine the site uses: SQLite accepts some queries on missing columns that MariaDB rejects.

Report what you changed, what you tested, and what you did not test.
