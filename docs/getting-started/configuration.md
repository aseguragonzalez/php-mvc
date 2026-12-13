# Configuration Reference

Per-app settings live in **`mvc.config.json`**, next to the app's `index.php`. `mvc create-app` writes it; `migrations:enable`, `auth:enable`, `background-tasks:enable` and their `disable` counterparts update it. `PhpMvc\Config\MvcConfig::load($basePath)` reads it and returns `MvcConfig::defaults()` when the file is missing.

## Keys

| Key | Type | `create-app` writes | Description |
|-----|------|---------------------|-------------|
| `jsAssetsPath` | string | `./assets/scripts` | Directory of the JS bundles, relative to the app root. Also the URL base in layouts (`/assets/scripts`). |
| `cssAssetsPath` | string | `./assets/styles` | Same for CSS. |
| `mainJsBundler` | string | `main.min.js` | Minified JS bundle written by `mvc create-bundle`. |
| `mainCssBundler` | string | `main.min.css` | Minified CSS bundle. |
| `devMainJsBundler` | string | `main.js` | Unminified JS bundle written by `mvc watch-assets`. |
| `devMainCssBundler` | string | `main.css` | Unminified CSS bundle. |
| `useDevAssets` | bool | `false` | When `true`, `UiAssetsSettings::fromConfig()` points layouts at the dev bundles. |
| `assetRoutes` | array | one group, `default`, with `assets/scripts/main.js` and `assets/styles/main.css` | Ordered groups of source files merged into the bundles. `MvcConfig::defaults()` has `[]`. See [Asset Bundling](../modules/assets.md). |
| `i18nPath` | string | `./assets/i18n` | Directory of the `{language}.json` translation files. The generated bootstrap passes it to `LanguageSettings`. |
| `migrationsFolderPath` | string | `""` | Migration module folder under the app root. Set by `mvc migrations:enable`. |
| `migrationsEnabled` | bool | `false` | Checked by the generated `Migrations/index.php`. A missing key counts as **enabled**. |
| `backgroundTasksFolderPath` | string | `""` | Background tasks module folder. |
| `backgroundTasksEnabled` | bool | `false` | Checked by the generated `BackgroundTasks/index.php` and `mvc background-tasks:run`. A missing key counts as disabled. |
| `backgroundTasksPollIntervalSeconds` | int | `0` | Not read by the generated worker; use `--interval=N` (see [Background Tasks](../modules/background-tasks.md)). |
| `authenticationEnabled` | bool | `false` | Flag for your own code: nothing generated reads it. A missing key counts as disabled. |

## Loading the config at runtime

The generated bootstrap already loads it for the language and asset settings. To switch authentication on from the flag, add to `index.php` before `handle()`:

```php
use PhpMvc\Config\MvcConfig;

$config = MvcConfig::load(__DIR__);
if ($config->isAuthenticationEnabled()) {
    $app->useAuthentication();
    $app->useAuthorization();
}
```

`isMigrationsEnabled()`, `isBackgroundTasksEnabled()` and `isAuthenticationEnabled()` apply the missing-key rules above.

## Related documentation

- [Asset Bundling](../modules/assets.md) — `assetRoutes` and the bundle commands.
- [Database Migrations](../modules/migrations.md).
- [Background Tasks](../modules/background-tasks.md).
- [Authentication](../security/authentication.md).
