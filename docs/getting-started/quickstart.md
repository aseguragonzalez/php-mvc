# Quickstart

From an empty Composer project to a running app with a page of your own. Every step below was run as written.

## 1. Install

```bash
composer require aseguragonzalez/php-mvc php-di/php-di monolog/monolog nyholm/psr7
```

The framework itself only requires PSR interfaces. The files `mvc create-app` generates import PHP-DI (container), Monolog (logger) and Nyholm PSR-7 (PSR-17 factories), so install them too, or replace them in the generated bootstrap.

## 2. Scaffold the app

```bash
vendor/bin/mvc create-app ./src/MyApp --name=MyApp --namespace='App\MyApp'
```

The target directory must be empty or missing, and a `composer.json` must exist in it or a parent directory. Map the namespace in `composer.json` and regenerate the autoloader:

```json
"autoload": {
    "psr-4": {
        "App\\MyApp\\": "src/MyApp/"
    }
}
```

```bash
composer dump-autoload
```

Generated files:

```
src/MyApp/
├── index.php                 # front controller: builds the container, the PSR-7 request, emits the response
├── .htaccess                 # Apache: static assets served directly, everything else to index.php
├── MyAppApp.php              # extends MvcWebApp; router() returns RouterBuilder::build()
├── MyAppBootstrap.php        # composition root: settings, logger, PSR-17 factory, lazy PDO
├── MyAppSettings.php         # database settings (MySQL DSN)
├── mvc.config.json           # feature flags and asset paths
├── Controllers/
│   ├── HomeController.php    # index() action + static getRoutes()
│   └── RouterBuilder.php     # collects every controller's getRoutes()
├── Models/
├── Views/
│   ├── layout.html
│   ├── Home/index.html
│   └── Shared/401.html, 403.html, 404.html, 500.html
└── assets/
    ├── i18n/en.json
    ├── scripts/main.js
    └── styles/main.css
```

The app folder is the web root: `index.php` sits next to the views and assets.

## 3. Run it

```bash
php -S 127.0.0.1:8080 -t src/MyApp
```

`http://127.0.0.1:8080/` shows **Welcome to MyApp**; an unknown path renders `Views/Shared/404.html` with status 404. The built-in server serves existing files (the CSS and JS bundles) and sends every other path to `index.php`.

No database is needed until something asks the container for `PDO`. The connection settings come from `MY_APP_DATABASE_HOST`, `MY_APP_DATABASE_NAME`, `MY_APP_DATABASE_USER` and `MY_APP_DATABASE_PASSWORD` (the prefix is the app name in upper snake case: `MyApp` → `MY_APP`), defaulting to `localhost`, `my_app`, `root` and an empty password.

The layout links `/assets/styles/main.min.css` and `/assets/scripts/main.min.js`; build them with `vendor/bin/mvc create-bundle --app-path=src/MyApp` (see [Asset Bundling](../modules/assets.md)).

## 4. Add a page

A controller declares its own routes; `RouterBuilder` collects them. `src/MyApp/Controllers/ItemsController.php`:

```php
<?php

declare(strict_types=1);

namespace App\MyApp\Controllers;

use PhpMvc\Actions\Responses\ActionResponse;
use PhpMvc\Controllers\Controller;
use PhpMvc\Routes\Path;
use PhpMvc\Routes\Route;
use PhpMvc\Routes\RouteMethod;

final class ItemsController extends Controller
{
    public function show(int $id): ActionResponse
    {
        return $this->view(model: (object) [
            'pageTitle' => "Item {$id}",
            'item' => (object) ['id' => $id, 'name' => "Item <{$id}>"],
        ]);
    }

    /**
     * @return array<Route>
     */
    public static function getRoutes(): array
    {
        return [
            Route::create(
                method: RouteMethod::Get,
                path: Path::create('/items/{int:id}'),
                controller: self::class,
                action: 'show',
            ),
        ];
    }
}
```

Register the routes in `Controllers/RouterBuilder.php`:

```php
return new Router(routes: [
    ...$homeRoutes,
    ...ItemsController::getRoutes(),
]);
```

`view()` without a name renders `Views/<Controller name without "Controller">/<action>.html`, here `Views/Items/show.html`:

```html
{{#layout layout:}}
<section>
    <h1>{{item->name}}</h1>
    <p>#{{item->id}} {{home.welcome}}</p>
</section>
```

The model's properties are the template's top-level names (`{{pageTitle}}` in the layout, `{{item->name}}` here) and are HTML-escaped. `{{home.welcome}}` is not in the model, so it is looked up in `assets/i18n/en.json`.

`/items/7` renders `Item &lt;7&gt;`; `/items/abc` doesn't match `{int:id}` and returns the 404 page.

## Next steps

- [Configuration Reference](configuration.md) — every `mvc.config.json` key.
- [Routing](../web/routing.md) and [Controllers](../web/controllers.md).
- [Views & Templates](../web/views.md) — the template language.
- [Request Binding](../web/request-binding.md) — how action parameters are filled from the request.
- [CLI Reference](../cli/reference.md) — all `mvc` commands.
