# Identity Manager

`IdentityManager` is the contract between the authentication middleware and your application's user store. The package ships a SQL-backed implementation; you can replace it.

## Default SQL implementation

`DefaultIdentityManager` uses PDO repositories over the tables `mvc auth:enable` creates. Register it with:

```php
use PhpMvc\Security\Dependencies;

Dependencies::configure($container);
```

It binds, resolving each one immediately (so register `PDO`, `AuthSettings` and a `ChallengeNotificator` first):

- `IdentityManager` → `DefaultIdentityManager`
- `UserIdentityRepository`, `SignInSessionRepository`, `SignUpChallengeRepository`, `ResetPasswordChallengeRepository` → their `Sql*` implementations (MySQL)
- each use case interface under `PhpMvc\Security\Application\` → its `*Handler`

The schema comes from the migration `mvc auth:enable` writes.

## Custom `IdentityManager`

To use another user store, skip `Dependencies::configure()` and register your own implementation of `PhpMvc\Security\IdentityManager`. It must implement every method of the interface (see [Authentication](authentication.md#identitymanager)); the middleware only calls `getIdentity()`, with `''` when there is no cookie, and redirects to sign-in when it throws `PhpMvc\Security\Domain\Exceptions\SessionExpiredException`.

```bash
vendor/bin/mvc auth:enable --skip-migrations
```

```php
$container->set(IdentityManager::class, $container->get(LdapIdentityManager::class));
```

With PHP-DI, `set(Interface::class, Implementation::class)` stores the class-name string, not an instance: pass an instance (as above) or `\DI\autowire(Implementation::class)`.

## `ChallengeNotificator`

`PhpMvc\Security\Domain\Services\ChallengeNotificator` delivers the sign-up and reset-password tokens (email, SMS, a queue). `Dependencies::configure()` doesn't register one and fails without it:

```php
interface ChallengeNotificator
{
    public function sendSignUpChallenge(string $email, SignUpChallenge $challenge): void;
    public function sendResetPasswordChallenge(string $email, ResetPasswordChallenge $challenge): void;
}
```

resbooking queued a background task for each (`BackgroundTaskChallengeNotificator`):

```php
use PhpMvc\BackgroundTasks\Application\RegisterTask\RegisterTask;
use PhpMvc\BackgroundTasks\Application\RegisterTask\RegisterTaskCommand;
use PhpMvc\Security\Domain\Entities\ResetPasswordChallenge;
use PhpMvc\Security\Domain\Entities\SignUpChallenge;
use PhpMvc\Security\Domain\Services\ChallengeNotificator;

final readonly class BackgroundTaskChallengeNotificator implements ChallengeNotificator
{
    public function __construct(private RegisterTask $registerTask) {}

    public function sendSignUpChallenge(string $email, SignUpChallenge $challenge): void
    {
        $this->registerTask->execute(new RegisterTaskCommand(
            taskType: 'send_sign_up_challenge_email',
            arguments: [
                'email' => $email,
                'token' => $challenge->getToken(),
                'expiresAt' => $challenge->expiresAt->format('c'),
            ],
        ));
    }

    public function sendResetPasswordChallenge(string $email, ResetPasswordChallenge $challenge): void
    {
        $this->registerTask->execute(new RegisterTaskCommand(
            taskType: 'send_reset_password_challenge_email',
            arguments: [
                'email' => $email,
                'token' => $challenge->getToken(),
                'expiresAt' => $challenge->expiresAt->format('c'),
            ],
        ));
    }
}
```

`RegisterTask` is bound by `BackgroundTasksBootstrap::configure()`; call it before `Dependencies::configure()` and register the notificator in between. See [Background Tasks](../modules/background-tasks.md).

## `Identity` interface

Your identity object must implement the `Identity` contract:

```php
interface Identity
{
    public function isAuthenticated(): bool;
    public function username(): string;
    public function getRoles(): array;
    public function hasRole(string $role): bool;
}
```

`getRoles()` is what the `Authorization` middleware checks against a route's `roles`. `PhpMvc\Security\Domain\Entities\CurrentIdentity::build(bool $isAuthenticated, array $roles, string $username)` is the implementation the framework uses.
