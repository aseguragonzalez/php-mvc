# CLI Reference

The `mvc` binary provides scaffolding, code generation, and development tooling. Run it from the project root via `vendor/bin/mvc`; `vendor/bin/mvc <command> --help` prints a command's options. Pass `--path`/`--app-path` explicitly: with the default `.`, `migrations:enable` and `initialize-background-tasks` write a wrong autoload path ([#111](https://github.com/aseguragonzalez/php-mvc/issues/111)).

## App scaffolding

### `mvc create-app`

Scaffold a new MVC application structure.

```bash
vendor/bin/mvc create-app <path> --name=<AppName> --namespace=<Namespace>
```

| Option | Required | Description |
|--------|----------|-------------|
| `<path>` | Yes | Target directory for the new app. |
| `--name` | Yes | App class name (e.g. `MyApp`). Used for generated class names. |
| `--namespace` | Yes | PHP namespace (e.g. `'App\MyApp'`). |

Generates `index.php`, `.htaccess`, `{Name}App.php`, `{Name}Bootstrap.php`, `{Name}Settings.php`, `mvc.config.json`, `Controllers/` (`HomeController`, `RouterBuilder`), `Models/`, `Views/` (layout, home page, 401/403/404/500 pages) and `assets/` (i18n, scripts, styles). Fails if the directory isn't empty or no parent directory has a `composer.json`. See the [Quickstart](../getting-started/quickstart.md) for the packages the generated files need.

---

## Database migrations

### `mvc migrations:enable`

Enable the migrations module for an app.

```bash
vendor/bin/mvc migrations:enable [--path=<app-dir>] [--folder=<folder>]
```

| Option | Default | Description |
|--------|---------|-------------|
| `--path` | `.` | MVC app root (contains `index.php` + `mvc.config.json`). |
| `--folder` | `Migrations` | Migration module folder name under the app root. |

Creates the migration folder structure, writes `index.php`, and sets `migrationsEnabled: true` in `mvc.config.json`. Fails if the folder exists.

Alias: `mvc initialize-migrations` (deprecated).

---

### `mvc migrations:disable`

Disable the migrations module.

```bash
vendor/bin/mvc migrations:disable [--path=<app-dir>] [--remove-files] [--force]
```

| Option | Description |
|--------|-------------|
| `--path` | App root (default: current directory). |
| `--remove-files` | Delete migration module files from disk. Requires `--force`. |
| `--force` | Confirm destructive file removal. |

---

### `mvc migrations:create`

Create a new timestamped migration folder with empty forward and rollback scripts.

```bash
vendor/bin/mvc migrations:create --app-path=<app-dir>
# or name the migrations directory directly:
vendor/bin/mvc migrations:create --path=<migrations-dir>
```

---

### `mvc migrations:run`, `mvc migrations:test`

```bash
vendor/bin/mvc migrations:run --app-path=<app-dir>
vendor/bin/mvc migrations:test --app-path=<app-dir> --migration=<YmdHis>
```

Both currently fail with `LogicException: No migration runner provided` ([#111](https://github.com/aseguragonzalez/php-mvc/issues/111)). Use `php <app-dir>/Migrations/index.php` and `php <app-dir>/Migrations/index.php --test=<YmdHis>`; see [Database Migrations](../modules/migrations.md#run-and-test).

---

## Authentication

### `mvc auth:enable`

Enable the authentication module; optionally generate SQL migrations for the default user/session tables.

```bash
vendor/bin/mvc auth:enable [--path=<app-dir>] [--skip-migrations]
```

| Option | Description |
|--------|-------------|
| `--skip-migrations` | Only set `authenticationEnabled: true`. No SQL files created. |

Without `--skip-migrations` the migrations module must be enabled. Does nothing if authentication is already enabled.

---

### `mvc auth:disable`

Disable the authentication module.

```bash
vendor/bin/mvc auth:disable [--path=<app-dir>] [--skip-migrations]
```

Without `--skip-migrations`, generates a migration to drop the default auth tables.

---

## Background tasks

### `mvc initialize-background-tasks`

Scaffold `<app>/BackgroundTasks/` (`index.php`, `{Name}BackgroundTasksBootstrap.php`, `Handlers/`, `Tasks/`). Sets `backgroundTasksEnabled: false`.

```bash
vendor/bin/mvc initialize-background-tasks --path=<app-dir> --name=<AppName> --namespace=<AppNamespace>
```

`--name` and `--namespace` are required; the generated classes go in `<AppNamespace>\BackgroundTasks`.

---

### `mvc background-tasks:enable`

Enable the background tasks module; optionally generate the `background_tasks` migration.

```bash
vendor/bin/mvc background-tasks:enable [--path=<app-dir>] [--skip-migrations]
```

| Option | Description |
|--------|-------------|
| `--skip-migrations` | Only set `backgroundTasksEnabled: true`. Use with a custom `TaskRepository`. |

Requires `initialize-background-tasks` first, and the migrations module unless `--skip-migrations`.

---

### `mvc background-tasks:disable`

Disable the background tasks module.

```bash
vendor/bin/mvc background-tasks:disable [--path=<app-dir>] [--skip-migrations]
```

---

### `mvc background-tasks:run`

Run the configured worker entrypoint (`BackgroundTasks/index.php`).

```bash
vendor/bin/mvc background-tasks:run [--app-path=<app-dir>] [--force] [-- <args>...]
```

| Option | Description |
|--------|-------------|
| `--app-path` | App root (default: current directory). |
| `--force` | Skip the CLI's `backgroundTasksEnabled` check. `BackgroundTasks/index.php` still exits with 1 when it is `false`. |
| `-- <args>` | Arguments forwarded to `BackgroundTasks/index.php` (e.g. `-- --interval=60`). |

---

## Asset bundling

### `mvc watch-assets`

Watch source files and rebuild unminified JS/CSS bundles on change (development). On a freshly scaffolded app the sources are also the outputs; see [Asset Bundling](../modules/assets.md#scaffolded-apps).

```bash
vendor/bin/mvc watch-assets --app-path=<app-dir>
```

---

### `mvc create-bundle`

Merge and minify all source JS/CSS into production bundles.

```bash
vendor/bin/mvc create-bundle --app-path=<app-dir>
```

---

## Deprecated commands

| Command | Replacement |
|---------|-------------|
| `mvc initialize-migrations` | `mvc migrations:enable` |
