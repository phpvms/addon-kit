# Theme integration

1. Set `"type": "theme"` in `manifest.json`.
2. Add root `theme.json` with a stable `name`, `extends`, `kind`, and `data` value. Check the installed theme engine and a bundled theme before choosing values.
3. Put Blade templates under `resources/views/`. Use `registerAppComponents()` for component namespaces, `configureAppTheme()` for theme configuration, and `registerThemeOptions(string $theme)` for operator-editable option tabs.
4. Use `registerPageSections()` only for page-section types the theme owns. Keep request-specific state out of provider boot code.
5. When adding a core hook listener, first check whether `addon:make-hook` is listed, then read its help. Otherwise create a typed `#[AddonListener]` manually under the existing hook directory.
6. Build browser assets in the theme repository and ship distributable files under `public/`. Run `php artisan addons:relink` after enabling or changing public assets.
7. Package the contents so `manifest.json`, `composer.json`, `theme.json`, the mapped source directory, views, and built assets are at the archive root.
8. On a disposable phpvms instance, enable the theme addon, rebuild the addon cache, select the theme, render a representative page, and load one built asset.

The bundled Airside theme provides current metadata examples at `modules/phpvms-airside-theme/manifest.json` and `modules/phpvms-airside-theme/theme.json`. Theme-only provider declarations are gated by manifest type at `app/Contracts/Addons/AddonServiceProvider.php`. Public asset links are built by `app/Features/Addons/Support/AddonAssetLinker.php`.

## Pilot views

1. The bundled Airside theme uses TallStackUI (`x-ts-` prefix), Livewire and Alpine. It loads no Bootstrap, jQuery or select2.
2. Link assets with `Theme::url()` or `asset()`. `public_asset()` is deprecated.
3. Show airport codes with `dpt_icao`, `arr_icao`, `alt_icao` or `$airport->icao`, never an airport id.

Docs: [Themes](https://docs.phpvms.net/extending/themes/theming) and [Layouts](https://docs.phpvms.net/extending/themes/layouts).
