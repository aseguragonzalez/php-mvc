# Installation

## Requirements

| Requirement | Version |
|-------------|---------|
| PHP | 8.4 or later |
| Composer | 2.x |

## Install the package

```bash
composer require aseguragonzalez/php-mvc
```

The package requires only PSR interfaces (`psr/container`, `psr/http-message`, `psr/http-factory`, `psr/http-server-handler`, `psr/http-server-middleware`, `psr/log`). An app also needs implementations of them. The files `mvc create-app` generates use:

```bash
composer require php-di/php-di monolog/monolog nyholm/psr7
```

## Verify the CLI

```bash
vendor/bin/mvc --help
```

lists the commands; `vendor/bin/mvc <command> --help` shows one command's options.

## Container

`MvcWebApp` takes a `PhpMvc\MutableContainerInterface`: a PSR-11 container with `set(string $id, mixed $value): void`. The framework writes its own services into it on every request. With PHP-DI, declare an empty subclass (the generated `index.php` does this):

```php
$container = new class extends \DI\Container implements \PhpMvc\MutableContainerInterface {};
```

The container must autowire classes: the framework resolves controllers, middlewares and its own services by class name.

## PSR-7 and PSR-17

`MvcWebApp::handle()` takes a PSR-7 `ServerRequestInterface` and returns a `ResponseInterface`; it does not read PHP globals. Your front controller builds the request and emits the response with `PhpMvc\ResponseEmitter::emit()`. The framework resolves `Psr\Http\Message\ResponseFactoryInterface` from the container and throws if it isn't registered; the generated `index.php` also needs `ServerRequestFactoryInterface`. The generated bootstrap registers `Nyholm\Psr7\Factory\Psr17Factory` for both.

## Next step

[Quickstart →](quickstart.md) — scaffold an app and add a page.
