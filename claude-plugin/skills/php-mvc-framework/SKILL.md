---
name: php-mvc-framework
description: Use when writing or changing code in a PHP project that depends on aseguragonzalez/php-mvc (namespace PhpMvc\, `vendor/bin/mvc`), or when starting a new web app on it - scaffolding an app, adding a route, controller, action, view or layout, binding form or JSON input, adding middleware, i18n, assets, authentication or authorization, migrations or background tasks, or wiring the bootstrap. Tells you which installed guide to read for the task and what order matters.
---

# php-mvc framework

Composer installs the guides next to the code. Read them from there, not from memory: they match the installed
version.

```
vendor/aseguragonzalez/php-mvc/docs/
  getting-started/  installation.md, quickstart.md (scaffold, run, add a page), configuration.md (mvc.config.json)
  core-concepts/    architecture.md (namespaces), request-lifecycle.md (what handle() does, middleware stages)
  web/              routing.md, controllers.md, views.md, middleware.md, request-binding.md
  security/         authentication.md, authorization.md, identity-manager.md, csrf.md
  modules/          migrations.md, background-tasks.md, assets.md
  cli/reference.md  every mvc command and option
```

If `vendor/` isn't installed yet, run `composer install`. The same files are at
https://github.com/aseguragonzalez/php-mvc/tree/main/docs (latest version, not necessarily the installed one). When a
guide and `vendor/aseguragonzalez/php-mvc/src/` disagree, the source wins.

When the repository has no app yet, generate one and take it as the structural reference, following
`getting-started/quickstart.md`: `composer require aseguragonzalez/php-mvc php-di/php-di monolog/monolog nyholm/psr7`,
`vendor/bin/mvc create-app ./src/<App> --name=<App> --namespace='<Ns>'`, then map `<Ns>\` to `src/<App>/` in
`composer.json`. The layout it generates: `index.php` front controller, `<App>Bootstrap` composition root,
`Controllers/RouterBuilder` collecting each controller's static `getRoutes()`, `Views/<Controller>/<action>.html` with
`Views/layout.html`, error pages in `Views/Shared/`. When the repository already has an app, follow its conventions
first and use the guides for what it doesn't show.

## What to read for each task

| Task | Read |
| --- | --- |
| New page or endpoint | web/routing.md, web/controllers.md, quickstart.md "Add a page" |
| Template, layout, i18n text | web/views.md |
| Form or JSON input, request objects | web/request-binding.md |
| Middleware, error pages | web/middleware.md, core-concepts/request-lifecycle.md |
| Sign-in, sign-up, protected routes | security/authentication.md, security/authorization.md, security/identity-manager.md |
| Schema changes | modules/migrations.md |
| Work outside the request (emails) | modules/background-tasks.md |
| CSS/JS bundles | modules/assets.md |
| Any `mvc` command | cli/reference.md |

## Where order matters

- Run `mvc` from the project root and always pass `--path`/`--app-path` (e.g. `--path=src/MyApp`): with the default
  `.`, `migrations:enable` and `initialize-background-tasks` generate a wrong autoload path.
- Authentication bootstrap: register `PDO`, `AuthSettings` and a `ChallengeNotificator` before
  `PhpMvc\Security\Dependencies::configure($container)`; it resolves everything immediately. If the notificator uses
  `RegisterTask`, call `BackgroundTasksBootstrap::configure()` first.
- Background task handlers: register them on `MapTaskHandlerRegistry` after `BackgroundTasksBootstrap::configure()`.
- In `index.php`, call `useAuthentication()` (and `useAuthorization()`, which does nothing without it) and
  `addMiddleware()` before `$app->handle($request)`.

## Gotchas

- A controller constructor must call `parent::__construct()`, or `view()` fails on uninitialised `$headers`.
- `view(model:)` takes an object; its properties are the template's top-level names (`{{title}}`, not
  `{{model->title}}` unless the model has a `model` property). `{{a.b}}` is an i18n key, never a model path.
  `view('name')` is relative to the controller's view folder.
- Only `POST` routes read the request body. `bool` and `array` action parameters fail; put them in a request object
  (`array` needs `#[PhpMvc\Actions\ArrayOf(Type::class)]`). Nested and array fields bind only from a JSON body.
- `{float:x}` route parameters aren't validated (`abc` → `0.0`); validate in the action.
- `mvc migrations:run` and `migrations:test` always fail; run `php <app>/Migrations/index.php` (`--test=<YmdHis>`).
- `useCsrfProtection()` doesn't work as shipped (security/csrf.md).
- A route's `authRequired` and `roles` are enforced only when `index.php` calls both `useAuthentication()` and
  `useAuthorization()`; otherwise every route is served with the anonymous identity.
- `ErrorSettings` maps exceptions by exact class; map each exception class you want a specific page for.
