# Architecture

PHP MVC is a modular MVC framework. The core web layer handles routing, controllers, views, and the middleware pipeline. Optional feature modules (Security, Migrations, BackgroundTasks) are self-contained and can be enabled independently via the CLI.

## Module map

```mermaid
graph TD
    subgraph "PhpMvc\\ namespace"
        Web["Web\nRouting · Controllers · Views\nMiddleware · Request handling"]
        Security["Functional/Security\nSignUp · SignIn · ResetPassword\nSessions · Identity management"]
        Migrations["Apps/Migrations\nSchema versioning\nForward / Rollback scripts"]
        BgTasks["Apps/BackgroundTasks\nTask queue\nWorker loop"]
        CLI["Cli\nScaffolding · Code generation\nmvc binary"]
        DevTools["DevTools\nJS/CSS bundling\nMinification"]
    end

    PSR7["PSR-7\nServerRequestInterface\nResponseInterface"]
    PSR11["PSR-11\nContainerInterface"]
    PSR15["PSR-15\nMiddlewareInterface\nRequestHandlerInterface"]
    PSR3["PSR-3\nLoggerInterface"]

    Web --> PSR7
    Web --> PSR15
    Web --> PSR11
    Security --> PSR11
    Security --> PSR3
    Migrations --> PSR3
    BgTasks --> PSR3
    CLI --> Web
    CLI --> Security
    CLI --> Migrations
    CLI --> BgTasks
```

## Module internals

Each feature module exposes interfaces that your application depends on, and ships concrete SQL-backed implementations you can swap out:

```mermaid
graph LR
    I["Interfaces\nContracts your app depends on"]
    UC["Use cases\nApplication services"]
    SQL["SQL implementations\nPDO-backed repositories"]

    UC -->|uses| I
    SQL -->|implements| I
```

Register the SQL implementations in your container with one call (`PhpMvc\Security\Dependencies::configure($container)`, `PhpMvc\BackgroundTasks\BackgroundTasksBootstrap::configure($container)`), or bind your own implementations. Both resolve their services immediately, so register what they depend on (`PDO`, and for Security `AuthSettings` and a `ChallengeNotificator`) first.

## PSR compliance

| Standard | Role |
|----------|------|
| PSR-4 | Autoloading — all classes under `PhpMvc\` |
| PSR-7 | HTTP messages — `ServerRequestInterface`, `ResponseInterface` |
| PSR-11 | Dependency injection container — `ContainerInterface` |
| PSR-15 | HTTP middleware — `MiddlewareInterface`, `RequestHandlerInterface` |
| PSR-3 | Logging — `LoggerInterface` |

The framework depends only on the PSR interface packages (`psr/*`). You choose the concrete implementations.

## Namespace structure

`composer.json` maps `PhpMvc\` to several `src/` folders, so the folder names don't appear in the namespaces:

| Folder | Namespaces (examples) |
|--------|-----------------------|
| `src/` | `PhpMvc\AuthSettings`, `PhpMvc\ErrorSettings`, `PhpMvc\ErrorMapping`, `PhpMvc\HtmlViewEngineSettings`, `PhpMvc\MutableContainerInterface` |
| `src/Web/` | `PhpMvc\MvcWebApp`, `PhpMvc\ResponseEmitter`, `PhpMvc\LanguageSettings`, `PhpMvc\UiAssetsSettings`, `PhpMvc\Routes\*`, `PhpMvc\Controllers\Controller`, `PhpMvc\Actions\*`, `PhpMvc\Middlewares\*`, `PhpMvc\Requests\*`, `PhpMvc\Responses\*`, `PhpMvc\Views\*`, `PhpMvc\Config\MvcConfig` |
| `src/Functional/` | `PhpMvc\Security\*`, `PhpMvc\Files\*`, `PhpMvc\LoggerSettings` |
| `src/Apps/` | `PhpMvc\Migrations\*`, `PhpMvc\BackgroundTasks\*` |
| `src/Cli/` | `PhpMvc\Commands\*` (the `mvc` binary) |
| `src/DevTools/` | `PhpMvc\Tools\*` (asset builders) |

## Design principles

- **Escaped output** — `{{...}}` model values are HTML-escaped; `{{{...}}}` and i18n values are not.
- **Predictable behavior** — strong typing for action parameters and DTOs; no magic globals.
- **Simple integration** — everything wires through `MvcWebApp` and the PSR-11 container.
- **Explicit wiring** — middlewares and services are registered in the composition root before `handle()`.
