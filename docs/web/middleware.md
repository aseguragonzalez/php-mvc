# Middleware

`MvcWebApp` builds a PSR-15 pipeline on every request. The built-in middlewares have a fixed order; custom middlewares run after them, just before the request handler.

## Pipeline order

```mermaid
flowchart TD
    EH["ErrorHandling\n(always)"]
    Loc["Localization\n(always)"]
    CSRF["CsrfProtection\n(useCsrfProtection)"]
    Auth["Authentication\n(useAuthentication)"]
    Authz["Authorization\n(useAuthorization + useAuthentication)"]
    Custom["Custom middlewares\n(addMiddleware, in registration order)"]
    RH["RequestHandler\n(always)"]

    EH --> Loc --> CSRF --> Auth --> Authz --> Custom --> RH
```

The request flows top to bottom; the response goes back up.

## Built-in middlewares

### `ErrorHandling`

Catches any `Throwable` from the inner chain and renders the `ErrorMapping` registered for the exception's exact class in `ErrorSettings`, or the default mapping. Register `ErrorSettings` in the container (the generated bootstrap maps `RouteDoesNotFoundException` → 404, `AuthenticationRequiredException` → 401, `AccessDeniedException` → 403, anything else → 500).

```php
use PhpMvc\ErrorMapping;
use PhpMvc\ErrorSettings;

$container->set(ErrorSettings::class, new ErrorSettings(
    errorsMapping: [
        ArticleNotFound::class => new ErrorMapping(statusCode: 404, templateName: 'Shared/404', pageTitle: 'Not Found'),
    ],
    errorsMappingDefaultValue: new ErrorMapping(statusCode: 500, templateName: 'Shared/500', pageTitle: 'Error'),
));
```

A subclass of a mapped exception gets the default mapping: map each class you throw.

### `Localization`

Sets the request language; see [Request Lifecycle](../core-concepts/request-lifecycle.md#4-localization) and [Views](views.md#internationalization). Needs `LanguageSettings` in the container.

### `CsrfProtection` _(opt-in)_

`$app->useCsrfProtection()`. Currently not usable; see [CSRF Protection](../security/csrf.md).

### `Authentication` _(opt-in)_

`$app->useAuthentication()`. Replaces the anonymous identity with the one `IdentityManager::getIdentity()` returns for the auth cookie. It doesn't block anonymous requests; an expired session is redirected to `AuthSettings::$signInPath`. See [Authentication](../security/authentication.md).

### `Authorization` _(opt-in)_

`$app->useAuthorization()`; ignored unless `useAuthentication()` is also called. Enforces the matched route's `authRequired` and `roles`. See [Authorization](../security/authorization.md).

## Custom middlewares

Extend `PhpMvc\Middlewares\Middleware` (an abstract class implementing PSR-15 `MiddlewareInterface`); `addMiddleware()` is typed `class-string<Middleware>`:

```php
use PhpMvc\Middlewares\Middleware;
use PhpMvc\Requests\RequestContext;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class RateLimit extends Middleware
{
    public function __construct(private readonly RateLimiter $limiter) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $context = $request->getAttribute(RequestContext::class);
        // $context->getIdentity(), $context->set('key', $value) ...

        return $handler->handle($request);
    }
}
```

Register it in `index.php` before `handle()`:

```php
$app->addMiddleware(RateLimit::class);
```

It is resolved from the container on each request. The `RequestContext` attribute is the same object the container returns for `RequestContext::class`, so controllers can inject it and read what a middleware stored.
