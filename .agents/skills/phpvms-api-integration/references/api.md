# API integration

1. Put addon API routes in root `routes/api.php`. Core loads that file directly; it does not add a prefix or middleware for the addon.
2. Define an addon-specific `api/...` prefix, unique route names, authentication, authorization, and rate limiting in the route file.
3. Check the installed core's `routes/api.php` and middleware registration. At the checked revision, protected core endpoints use `api.auth` and per-route `scope:<name>:read|write`; do not assume another version has the same scopes.
4. Put controllers below the addon's mapped source directory. Follow the existing addon's response style and preserve published response contracts.
5. Use policies or route middleware for authorization. If available, read `php artisan help addon:make-policy`; otherwise add the policy under `app/Policies` and use `#[PolicyFor]` when needed.
6. If the API reacts to application events, check `addon:make-listener` and its help. Otherwise add an `#[AddonListener]` class under `app/Listeners`.
7. Test unauthenticated, under-scoped, authorized, validation-failure, not-found, and successful requests. Assert status and structured response data.

Addon API route loading is at `app/Contracts/Addons/AddonServiceProvider.php`. Current core authentication and scope examples are at `routes/api.php`. Listener and policy auto-discovery starts at `app/Contracts/Addons/AddonServiceProvider.php`.

## phpvms 8 rules

1. Airport id columns are keys, not codes. Send `dpt_icao`, `arr_icao`, `alt_icao` (`Flight`, `Pirep`) to clients.
2. Enums in `App\Enums` are native backed enums. Compare with the case; use `->value` to send or store.
3. Do not use the 7.x `ability:` middleware; it is an untested stub.
