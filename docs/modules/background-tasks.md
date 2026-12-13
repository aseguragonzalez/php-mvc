# Background Tasks

A MySQL-backed task queue: the web app records tasks, a separate worker process runs their handlers.

## Enable

Run from the project root and pass the app folder explicitly (the default `--path=.` writes a wrong autoload path, [#111](https://github.com/aseguragonzalez/php-mvc/issues/111)):

```bash
# 1. Scaffold <app>/BackgroundTasks/: index.php, {Name}BackgroundTasksBootstrap.php, Handlers/, Tasks/
vendor/bin/mvc initialize-background-tasks --path=src/MyApp --name=MyApp --namespace='App\MyApp'

# 2. Set backgroundTasksEnabled: true and write the migration creating `background_tasks`
vendor/bin/mvc background-tasks:enable --path=src/MyApp [--skip-migrations]
```

`--namespace` is the app's namespace; the generated classes live in `<namespace>\BackgroundTasks`. Step 2 refuses to run before step 1, and without `--skip-migrations` needs the [migrations module](migrations.md). Apply the migration with the migrations entrypoint (`php src/MyApp/Migrations/index.php`).

```bash
vendor/bin/mvc background-tasks:disable --path=src/MyApp [--skip-migrations]
```

Sets the flag to `false`; without `--skip-migrations` it writes a migration that drops `background_tasks`.

## Environment variables

The generated worker bootstrap reads, with the app name in upper snake case as prefix (`MyApp` → `MY_APP`):

| Variable | Default |
|----------|---------|
| `MY_APP_DATABASE_HOST` | `localhost` |
| `MY_APP_DATABASE_NAME` | app name in snake case |
| `MY_APP_DATABASE_USER` | `root` |
| `MY_APP_DATABASE_PASSWORD` | empty |
| `MY_APP_LOG_LEVEL` | `debug` |
| `MY_APP_SERVICE_NAME`, `MY_APP_SERVICE_VERSION`, `ENVIRONMENT` | logger metadata |

## Recording a task (web app)

The web app needs the module's services too: call `PhpMvc\BackgroundTasks\BackgroundTasksBootstrap::configure($container)` in its bootstrap after `PDO` is registered. It binds `RegisterTask`, `TaskRepository` (SQL), `TaskBus`, `TaskHandlerRegistry` and `ProcessPendingTasks`, resolving them immediately.

```php
use PhpMvc\BackgroundTasks\Application\RegisterTask\RegisterTask;
use PhpMvc\BackgroundTasks\Application\RegisterTask\RegisterTaskCommand;

$this->registerTask->execute(new RegisterTaskCommand(
    taskType: 'send_welcome_email',
    arguments: ['userId' => 42, 'email' => 'user@example.com'],
));
```

Argument keys must be non-empty strings; values scalars, `null` or nested arrays.

## Handling tasks (worker)

A handler implements `PhpMvc\BackgroundTasks\Domain\TaskHandler` (`handle(Task $task): void`; `$task->arguments`, `$task->taskType`). Register it in `{Name}BackgroundTasksBootstrap::register()` **after** `BackgroundTasksBootstrap::configure($container)`, as resbooking did:

```php
use PhpMvc\BackgroundTasks\Infrastructure\MapTaskHandlerRegistry;

BackgroundTasksBootstrap::configure($container);

/** @var MapTaskHandlerRegistry $registry */
$registry = $container->get(MapTaskHandlerRegistry::class);
$registry->register('send_welcome_email', $container->get(SendWelcomeEmailHandler::class));
```

The stub's `$handlerMap` array is not read by anything; leave it empty.

Each batch takes up to 100 pending tasks. A task whose type has no handler is marked processed and dropped. A handler that throws rolls its transaction back, so the task stays pending and is retried on every batch.

## Running the worker

```bash
php src/MyApp/BackgroundTasks/index.php                # one batch, then exit (cron)
php src/MyApp/BackgroundTasks/index.php --interval=60  # loop, sleeping 60 s between batches
vendor/bin/mvc background-tasks:run --app-path=src/MyApp [--force] [-- --interval=60]
```

`index.php` exits with 1 when `backgroundTasksEnabled` is `false`; `--force` only skips the CLI's own check, so it doesn't help. `backgroundTasksPollIntervalSeconds` in `mvc.config.json` is not read: use `--interval`. In loop mode, with the `pcntl` extension, `SIGINT`/`SIGTERM` stop the worker after the current batch.

## Custom `TaskRepository`

`PhpMvc\BackgroundTasks\Domain\Repositories\TaskRepository`: `save(Task $task): void`, `findPending(int $limit): array`. `BackgroundTasksBootstrap::configure()` binds the SQL repository and immediately builds `RegisterTask` and `ProcessPendingTasks` with it, overwriting a `TaskRepository` bound before the call ([#111](https://github.com/aseguragonzalez/php-mvc/issues/111)). A custom repository therefore needs its own wiring of `RegisterTaskHandler` and `ProcessPendingTasksHandler` instead of `configure()`.

## Related documentation

- [Database Migrations](migrations.md).
- [Identity Manager](../security/identity-manager.md) — challenge notifications as background tasks.
