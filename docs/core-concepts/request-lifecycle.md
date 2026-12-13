# Request Lifecycle

This page traces the path of an HTTP request through the framework from the moment PHP is invoked until the response is sent.

## Sequence diagram

```mermaid
sequenceDiagram
    participant B as Browser
    participant E as index.php
    participant App as MvcWebApp
    participant EH as ErrorHandling
    participant Loc as Localization
    participant CSRF as CsrfProtection
    participant Auth as Authentication
    participant Authz as Authorization
    participant Cu as Custom middlewares
    participant RH as RequestHandler
    participant C as Controller

    B->>E: HTTP request
    E->>E: build PSR-7 ServerRequest
    E->>App: handle(request)
    App->>EH: handle(request)
    EH->>Loc: handle(request)
    Loc->>CSRF: handle(request) [optional]
    CSRF->>Auth: handle(request) [optional]
    Auth->>Authz: handle(request) [optional]
    Authz->>Cu: handle(request) [addMiddleware]
    Cu->>RH: handle(request)
    RH->>RH: Router::get() — match route
    RH->>RH: ActionParameterBuilder — bind params
    RH->>C: invoke action
    C-->>RH: ActionResponse
    RH-->>Cu: PSR-7 Response
    Cu-->>Authz: PSR-7 Response
    Authz-->>Auth: PSR-7 Response
    Auth-->>CSRF: PSR-7 Response
    CSRF-->>Loc: PSR-7 Response
    Loc-->>EH: PSR-7 Response
    EH-->>App: PSR-7 Response
    App-->>E: PSR-7 Response
    E->>B: status + headers + body
```

## Stage-by-stage explanation

### 1. Entrypoint (`index.php`)

The front controller registers the services on the container (the generated `{Name}Bootstrap::register()`), builds the `ServerRequestInterface` from PHP globals, calls `$app->handle($request)` and emits the result with `ResponseEmitter::emit()`.

### 2. `MvcWebApp::handle()`

On every call it creates a new `RequestContext` holding an anonymous identity, stores it in the container and as the request attribute `RequestContext::class`, registers the router, view engine and request handler, and builds the middleware chain. `ResponseFactoryInterface` must already be in the container.

### 3. `ErrorHandling`

Always outermost. Catches any `Throwable` from the inner chain, logs it, and renders the `ErrorMapping` registered in `ErrorSettings::$errorsMapping` for the exception's exact class (`get_class()`; parent classes don't match), or `errorsMappingDefaultValue`. The mapping's `templateName` is rendered as a view with the mapping as model (`{{pageTitle}}`, `{{statusCode}}`).

### 4. `Localization`

Picks the language from the language cookie (`LanguageSettings::$cookieName`, default `lang`), else the first `Accept-Language` entry that exactly matches `LanguageSettings::$languages`, else `defaultValue`. Stores it in `RequestContext` and sets the cookie and `Content-Language`. A `POST` to `LanguageSettings::$setUrl` (default `/set-language`) with a `language` field sets the cookie and redirects (302) to the `Referer`.

### 5. `CsrfProtection` _(opt-in)_

Enabled with `$app->useCsrfProtection()`. Currently not usable; see [CSRF Protection](../security/csrf.md).

### 6. `Authentication` _(opt-in)_

Enabled with `$app->useAuthentication()`. Reads the auth cookie (`AuthSettings::$cookieName`, default `auth`) and asks `IdentityManager::getIdentity()` for the identity. An expired or unknown session redirects (303) to `AuthSettings::$signInPath` and removes the cookie, on any route.

### 7. `Authorization` _(opt-in)_

Enabled with `$app->useAuthorization()`, and only added when `useAuthentication()` is also called. Checks the matched route's `authRequired` and `roles`; see [Authorization](../security/authorization.md).

### 8. Custom middlewares

Added with `$app->addMiddleware(SomeMiddleware::class)`, resolved from the container, run in registration order.

### 9. `RequestHandler`

Matches the route (`RouteDoesNotFoundException` when none matches), binds the action parameters (see [Request Binding](../web/request-binding.md)), resolves the controller from the container, calls the action and turns its `ActionResponse` into a PSR-7 response.

### 10. Response

The response travels back out through the middlewares, which may add headers (`Content-Language`, cookies), and `index.php` emits it.

## Adding custom middleware

```php
$app->addMiddleware(MyRateLimitMiddleware::class);
```

See [Middleware](../web/middleware.md).
