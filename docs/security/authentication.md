# Authentication

Cookie-based authentication with SQL storage. The framework provides the middleware, the `IdentityManager` and its use cases; your controllers provide the sign-in, sign-up and sign-out pages and write the cookie.

## Enable with the CLI

From the app root (where `index.php` and `mvc.config.json` live):

```bash
vendor/bin/mvc auth:enable [--path=<app-dir>] [--skip-migrations]
```

Sets `authenticationEnabled: true`. Without `--skip-migrations` it needs the migrations module ([`migrations:enable`](../modules/migrations.md)) and writes `<app>/<migrationsFolder>/migrations/<YmdHis>/0001_migration.sql` (and `.rollback.sql`) creating `users`, `user_roles`, `sign_up_challenges`, `sign_in_challenges`, `reset_password_challenges` and `sign_in_sessions` (MySQL). If authentication is already enabled it does nothing.

```bash
vendor/bin/mvc auth:disable [--path=<app-dir>] [--skip-migrations]
```

Without `--skip-migrations` it writes a migration that drops those tables.

The flag only matters to code that reads it: nothing generated switches the middleware on.

## Wiring

In the bootstrap, after `PDO` and `AuthSettings` and before `Dependencies::configure()`, which resolves every service immediately:

```php
use PhpMvc\AuthSettings;
use PhpMvc\Security\Dependencies;
use PhpMvc\Security\Domain\Services\ChallengeNotificator;

$container->set(AuthSettings::class, new AuthSettings('/accounts/sign-in', '/accounts/sign-out')); // generated
$container->set(ChallengeNotificator::class, $container->get(EmailChallengeNotificator::class));
Dependencies::configure($container);
```

Without a `ChallengeNotificator`, `configure()` throws (the sign-up and reset-password handlers need it). See [Identity Manager](identity-manager.md).

In `index.php`, before `handle()`:

```php
$app->useAuthentication();
$app->useAuthorization(); // optional; needs useAuthentication()
```

## What the middleware does

`Authentication` reads the cookie named `AuthSettings::$cookieName` (default `auth`) and puts `IdentityManager::getIdentity($token)` in the `RequestContext` (`getIdentity()`, `getIdentityToken()`). No cookie gives the anonymous identity. A token whose session expired or doesn't exist redirects (303) to `AuthSettings::$signInPath` and removes the cookie, on any route, public ones included.

## Signing in and out

The use cases don't touch cookies: the controller writes and clears the cookie. resbooking's `AccountsController` did it like this:

```php
use PhpMvc\AuthSettings;
use PhpMvc\Responses\Headers\SetCookie;
use PhpMvc\Security\Domain\Exceptions\InvalidCredentialsException;
use PhpMvc\Security\IdentityManager;
use Psr\Http\Message\ServerRequestInterface;

public function signInUser(SignInRequest $request): ActionResponse
{
    try {
        $challenge = $this->identityManager->signIn($request->username, $request->password, $request->keepMeSignedIn());
    } catch (InvalidCredentialsException) {
        return $this->view('signIn', model: SignIn::withErrors(['username' => '{{accounts.signin.form.invalid-credentials}}']));
    }
    $this->addHeader(SetCookie::createSecureCookie(
        cookieName: $this->settings->cookieName,
        cookieValue: $challenge->getToken(),
        expires: $challenge->getExpiresAt()->getTimestamp(),
    ));

    return $this->redirectToAction('index', DashboardController::class);
}

public function signOut(ServerRequestInterface $request): ActionResponse
{
    $token = $request->getCookieParams()[$this->settings->cookieName] ?? '';
    if (is_string($token) && '' !== $token) {
        $this->identityManager->signOut($token);
    }
    $this->addHeader(SetCookie::removeCookie($this->settings->cookieName));

    return $this->redirectToAction('signIn');
}
```

Sessions are not refreshed automatically: call `IdentityManager::refreshSignInSession($token)` yourself if you want sliding expiry. Lifetimes (minutes) come from `PhpMvc\Security\ChallengesExpirationTime` (`signIn: 60`, `signInWithRememberMe: 43200`, `signUp: 1440`, `resetPasswordChallenge: 1440`, `refresh: 60`).

## `IdentityManager`

`PhpMvc\Security\IdentityManager` (`DefaultIdentityManager` after `Dependencies::configure()`):

| Method | Does |
|--------|------|
| `signUp(string $username, string $password, array $roles): void` | Creates an inactive user (username must be an email) and sends a sign-up challenge through `ChallengeNotificator`. Does nothing if the username exists. |
| `activateUserIdentity(string $token): void` | Activates the user of a sign-up challenge. |
| `signIn(string $username, string $password, bool $keepMeSignedIn): Challenge` | Checks the credentials and opens a session; the challenge's token is the cookie value. |
| `getIdentity(?string $token): Identity` | The session's identity, or anonymous for an empty token. |
| `refreshSignInSession(string $token): Challenge` | Extends the session. |
| `modifyUserIdentityPassword(string $token, string $currentPassword, string $newPassword): void` | Changes the password of the session's user. |
| `resetPasswordChallenge(string $username): void` | Sends a reset-password challenge. |
| `resetPasswordFromToken(string $token, string $newPassword): void` | Sets a new password from a reset challenge. |
| `signOut(string $token): void` | Closes the session. |

Failures are exceptions in `PhpMvc\Security\Domain\Exceptions\`: `InvalidCredentialsException`, `UserIsNotActiveException`, `UserBlockedException`, `UserIsNotFoundException`, `UsernameIsNotEmailException`, `SessionExpiredException`, `SignUpChallengeException`, `ResetPasswordChallengeException`.

Each method is also a use case under `PhpMvc\Security\Application\<UseCase>\` (`<UseCase>` interface, `<UseCase>Command`, `<UseCase>Handler` with `execute(<UseCase>Command)`); the reset-password request is `RequestResetPassword`.

## Related documentation

- [Authorization](authorization.md) — route-level access control.
- [Identity Manager](identity-manager.md) — `ChallengeNotificator` and custom implementations.
- [Database Migrations](../modules/migrations.md).
