# Authorization

The `Authorization` middleware enforces route-level access control. It reads security metadata from the matched `Route` and redirects or blocks requests that don't meet the requirements.

## Enable

```php
$app->useAuthentication(); // must run before Authorization
$app->useAuthorization();
```

`useAuthorization()` without `useAuthentication()` adds nothing to the pipeline. Unless the app calls both, `authRequired` and `roles` are not enforced: every route is served, with the anonymous identity.

## Route security metadata

Routes declare their access requirements at definition time:

```php
Route::create(
    RouteMethod::Get,
    Path::create('/dashboard'),
    DashboardController::class,
    'index',
    authRequired: true,        // requires a logged-in user
    roles: ['user', 'admin'],  // user must have at least one of these roles
);

Route::create(
    RouteMethod::Delete,
    Path::create('/admin/users/{int:id}'),
    AdminController::class,
    'destroy',
    authRequired: true,
    roles: ['admin'],          // admin only
);

Route::create(
    RouteMethod::Get,
    Path::create('/'),
    HomeController::class,
    'index',
    // authRequired defaults to false — public route
);
```

## Authorization rules

For the matched route, in this order:

| Condition | Result |
|-----------|--------|
| `authRequired: true` and the identity is not authenticated | 303 redirect to `AuthSettings::$signInPath`, auth cookie removed. |
| `roles` not empty and the identity has none of them (`Identity::getRoles()`) | `AccessDeniedException`, rendered through `ErrorSettings` (403 page in the generated bootstrap; the default mapping, 500, if unmapped). Applies even when `authRequired` is `false`, so an anonymous user gets it. |
| otherwise | Passes to the next middleware. |

`roles: []` (the default) lets through everyone `authRequired` lets through.

## Configuring the sign-in redirect

The generated bootstrap registers:

```php
use PhpMvc\AuthSettings;

$container->set(AuthSettings::class, new AuthSettings('/accounts/sign-in', '/accounts/sign-out'));
```

Signature: `AuthSettings(string $signInPath, string $signOutPath, string $cookieName = 'auth')`. The framework uses `signInPath` and `cookieName`; `signOutPath` is for your own controllers. Route the sign-in path to a public action.
