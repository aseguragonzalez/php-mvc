# Database Migrations

Timestamped folders of MySQL scripts with rollback scripts, applied by a small entrypoint the CLI generates. `migrations:test` also checks that a rollback restores the schema.

## Enable

Run from the project root and pass the app folder explicitly:

```bash
vendor/bin/mvc migrations:enable --path=src/MyApp [--folder=Migrations]
```

| Option | Default | Description |
|--------|---------|-------------|
| `--path` | `.` | App root (contains `index.php` and `mvc.config.json`). With the default `.`, the generated `index.php` gets a wrong autoload path ([#111](https://github.com/aseguragonzalez/php-mvc/issues/111)); pass the path. |
| `--folder` | `Migrations` | Module folder under the app root; keep it one level deep (the entrypoint takes `dirname(__DIR__)` as the app root). |

It fails if the folder already exists. It creates `<app>/<folder>/migrations/`, writes `<app>/<folder>/index.php`, and sets `migrationsFolderPath` and `migrationsEnabled: true`.

## Disable

```bash
vendor/bin/mvc migrations:disable --path=src/MyApp [--remove-files --force]
```

Sets `migrationsEnabled: false` and clears `migrationsFolderPath`. Files stay unless you pass both `--remove-files` and `--force`.

## Layout

```
<app>/Migrations/
├── index.php
└── migrations/
    ├── 20260101120000/
    │   ├── 0001_migration.sql
    │   └── 0001_migration.rollback.sql
    └── 20260201090000/
        └── ...
```

Each `YmdHis` folder is one migration. Every `*.sql` file whose name doesn't end in `rollback.sql` is a forward script, run in file-name order; the rollback scripts undo them.

## Create a migration

```bash
vendor/bin/mvc migrations:create --app-path=src/MyApp     # or --path=<migrations-dir>
```

Creates a new timestamped folder with an empty forward and rollback script. Two generators in the same second (e.g. `auth:enable` then `background-tasks:enable`) collide on the folder name and the second fails; run it again a second later.

## Run and test

`mvc migrations:run` and `mvc migrations:test` currently always fail with `LogicException: No migration runner provided` ([#111](https://github.com/aseguragonzalez/php-mvc/issues/111)). Run the generated entrypoint directly:

```bash
php src/MyApp/Migrations/index.php                          # apply pending migrations
php src/MyApp/Migrations/index.php --test=20260101120000    # test one migration
```

The entrypoint exits with 1 if `migrationsEnabled` is `false`. It connects with:

| Variable | Default |
|----------|---------|
| `MIGRATIONS_DATABASE_HOST` | `localhost` |
| `MIGRATIONS_DATABASE_NAME` | `migrations` |
| `MIGRATIONS_DATABASE_USER` | `migrations` |
| `MIGRATIONS_DATABASE_PASSWORD` | empty |

**Run** applies every migration folder not yet recorded in the table `migrations_history` and records its scripts (`migration`, `filename`, `created_at`). The framework doesn't create that table and ships no schema for it: create it yourself with those three columns. The insert uses `ON DUPLICATE KEY UPDATE`, so a unique key on (`migration`, `filename`) keeps it free of duplicates. At the first failing script it stops, runs the rollback scripts of what that migration had applied, and swallows the error: the exit code is 0 and the generated entrypoint logs to a `NullLogger`. Check the history table after running.

**Test** dumps the schema (`mysqldump --no-data`, so the `mysql` client tools must be installed), restores it into a temporary database, applies the migration, rolls it back and compares the schema with the starting one.

## Practices

- Write a rollback script for every forward script; `--test` depends on it.
- One concern per migration; never edit a migration once applied anywhere.

## Related documentation

- [CLI Reference](../cli/reference.md).
- [Background Tasks](background-tasks.md) and [Authentication](../security/authentication.md) — both generate migrations.
