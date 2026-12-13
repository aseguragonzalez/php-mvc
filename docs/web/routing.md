# Routing

The routing API maps URL patterns and HTTP methods to controller actions. `MvcWebApp::router()` returns the `Router`. In a generated app it returns `Controllers\RouterBuilder::build()`, which collects each controller's static `getRoutes()`.

## Core classes

| Class | Role |
|-------|------|
| `PhpMvc\Routes\Router` | Collection of routes (`new Router(routes: [...])` or `register()`); returns the first route, in registration order, that matches the method and path. |
| `PhpMvc\Routes\Route` | A single route: method + path + controller + action + security metadata. |
| `PhpMvc\Routes\RouteMethod` | Enum of HTTP methods: `Get`, `Post`, `Put`, `Patch`, `Delete`, `Head`, `Options`, `Trace`, `Connect`. |
| `PhpMvc\Routes\Path` | The path pattern string (`Path::create('/items/{int:id}')`). |

## Registering routes

The pattern a generated app uses (and the one resbooking used): each controller declares its routes, `RouterBuilder` collects them.

```php
use PhpMvc\Routes\Path;
use PhpMvc\Routes\Route;
use PhpMvc\Routes\RouteMethod;

final class ArticleController extends Controller
{
    /**
     * @return array<Route>
     */
    public static function getRoutes(): array
    {
        return [
            Route::create(RouteMethod::Get, Path::create('/articles/{int:id}'), self::class, 'show'),
            Route::create(
                RouteMethod::Post,
                Path::create('/articles/{int:id}/comments'),
                self::class,
                'addComment',
                authRequired: true,
                roles: ['user', 'admin'],
            ),
        ];
    }
}

// Controllers/RouterBuilder.php
return new Router(routes: [
    ...HomeController::getRoutes(),
    ...ArticleController::getRoutes(),
]);
```

`Route::create()` checks at creation that the controller extends `PhpMvc\Controllers\Controller` (`InvalidController`) and that the action method exists (`InvalidAction`). `Router::register()` throws `DuplicatedRouteException` for a route with the same method, path, controller and action; the constructor does not check duplicates.

## Typed path parameters

A request that doesn't match any route raises `RouteDoesNotFoundException`, which the generated `ErrorSettings` maps to the 404 page.

| Syntax | Matches | Action receives |
|--------|---------|-----------------|
| `{name}` | any segment without `/` | `string` |
| `{int:name}` | digits only | `int` |
| `{float:name}` | **any** segment without `/` (not validated) | `float`; a non-numeric value such as `abc` becomes `0.0` |
| `{uuid:name}` | `8-4-4-4-12` hexadecimal (any UUID version) | `string` |

Path parameters override query parameters of the same name. Paths match exactly: `/items/` doesn't match `/items`.

## Security metadata

```php
Route::create(
    RouteMethod::Post,
    Path::create('/admin/users/{int:id}/delete'),
    AdminController::class,
    'delete',
    authRequired: true,
    roles: ['admin'],
);
```

Both are enforced only when the app calls `useAuthentication()` and `useAuthorization()`; see [Authorization](../security/authorization.md).

- **`authRequired: true`** — an anonymous request is redirected (303) to `AuthSettings::$signInPath`.
- **`roles`** — the identity needs at least one of them (`Identity::getRoles()`), whatever `authRequired` says; otherwise `AccessDeniedException` (403 page with the generated `ErrorSettings`). An empty array allows everyone `authRequired` lets through.
