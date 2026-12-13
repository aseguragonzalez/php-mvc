# CSRF Protection

`PhpMvc\Middlewares\CsrfProtection` implements a double-submit cookie check. **It is not usable as shipped** ([#111](https://github.com/aseguragonzalez/php-mvc/issues/111)):

- Its constructor is `__construct(string $cookieName, ResponseFactoryInterface $responseFactory, array $protectedMethods = ['POST', 'PUT', 'PATCH', 'DELETE'])`. An autowiring container can't supply `$cookieName`, so `$app->useCsrfProtection()` fails unless you register the middleware yourself:

    ```php
    $container->set(CsrfProtection::class, new CsrfProtection('csrf', $container->get(ResponseFactoryInterface::class)));
    ```

- When the request has no token cookie, it generates a token but adds the `Set-Cookie` header to a response it then discards. The cookie is never set, so a protected request never has a matching cookie and gets `403 Invalid CSRF token`.

Until that is fixed, protect state-changing forms another way (e.g. `SameSite=Strict` cookies: the framework's `SetCookie::createSecureCookie()` already sets `Secure; HttpOnly; SameSite=Strict`).

## Behaviour once the cookie exists

For reference, with a token cookie present:

- Methods not in `$protectedMethods` pass through; the cookie's token is stored in the `RequestContext` and `CsrfProtection::getTokenFromContext(RequestContext $context): string` returns it.
- Protected methods compare (`hash_equals`) the cookie with the body field `_csrf`, or, if that is absent, the `X-CSRF-Token` header. A mismatch returns `403` with the body `Invalid CSRF token`; the controller isn't called.
- The token is independent of the authentication session and is never rotated.

To render it, put it in the view model (`view(model: (object) ['csrfToken' => $token])`) and print `{{csrfToken}}` in a hidden `_csrf` field or a `<meta>` tag.
