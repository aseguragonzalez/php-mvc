# PHP MVC

> [!WARNING]
> This package is abandoned: it gets no more features, fixes or security updates. Existing versions stay available on Packagist.

[![Packagist Version](https://img.shields.io/packagist/v/aseguragonzalez/php-mvc)](https://packagist.org/packages/aseguragonzalez/php-mvc)
[![PHP](https://img.shields.io/packagist/php-v/aseguragonzalez/php-mvc)](https://packagist.org/packages/aseguragonzalez/php-mvc)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](LICENSE)
[![CI](https://github.com/aseguragonzalez/php-mvc/actions/workflows/ci.yml/badge.svg)](https://github.com/aseguragonzalez/php-mvc/actions/workflows/ci.yml)
[![codecov](https://codecov.io/gh/aseguragonzalez/php-mvc/branch/main/graph/badge.svg)](https://codecov.io/gh/aseguragonzalez/php-mvc)
[![PHPStan](https://img.shields.io/badge/PHPStan-max-blue)](https://phpstan.org/)
[![PSR-15](https://img.shields.io/badge/PSR--15-compatible-brightgreen)](https://www.php-fig.org/psr/psr-15/)

Lightweight PHP 8.4+ MVC framework for building simple web applications. Routing, controllers, middleware, views, and a small set of opt-in modules (migrations, authentication, background tasks) — with only PSR standard interfaces as runtime dependencies.

## Requirements

- PHP 8.4 or later
- Composer 2.x

## Getting started

### Install

```bash
composer require aseguragonzalez/php-mvc php-di/php-di monolog/monolog nyholm/psr7
```

The framework requires only PSR interfaces; the files `mvc create-app` generates use PHP-DI, Monolog and Nyholm PSR-7.

### Create an app

```bash
vendor/bin/mvc create-app ./src/MyApp --name=MyApp --namespace='App\MyApp'
```

This generates the front controller, the app and bootstrap classes, a home controller and views, and `mvc.config.json`. Map the namespace in `composer.json` (`"App\\MyApp\\": "src/MyApp/"`) and serve it with `php -S 127.0.0.1:8080 -t src/MyApp`. See the [Quickstart](docs/getting-started/quickstart.md).

### Enable optional modules

```bash
vendor/bin/mvc migrations:enable --path=src/MyApp           # MySQL migrations in timestamped folders
vendor/bin/mvc auth:enable --path=src/MyApp                 # authentication tables and flag
vendor/bin/mvc initialize-background-tasks --path=src/MyApp --name=MyApp --namespace='App\MyApp'
vendor/bin/mvc background-tasks:enable --path=src/MyApp     # background task queue
```

See the [CLI reference](docs/cli/reference.md) for every command and its current limitations.

## Documentation

Full documentation is available at [aseguragonzalez.github.io/php-mvc](https://aseguragonzalez.github.io/php-mvc/) and in [`docs/`](docs/), which Composer also installs in `vendor/aseguragonzalez/php-mvc/docs/`.

## Claude Code plugin

The `php-mvc` plugin adds a skill that tells Claude which of the guides Composer installs in
`vendor/aseguragonzalez/php-mvc/docs` to read when it adds routes, controllers, views, middleware, authentication,
migrations or background tasks, and how to start from `mvc create-app` in a repository with no app yet.

A product repository declares it in its committed `.claude/settings.json`:

```json
{
  "extraKnownMarketplaces": {
    "php-mvc": {
      "source": { "source": "github", "repo": "aseguragonzalez/php-mvc" }
    }
  },
  "enabledPlugins": {
    "php-mvc@php-mvc": true
  }
}
```

The settings apply once the folder is trusted. Each clone installs the plugin once:

```bash
claude plugin install php-mvc@php-mvc --scope project
```

`claude plugin marketplace add aseguragonzalez/php-mvc --scope project` writes the marketplace entry for you. The skill
reads the docs from the installed package, so they match the version the repository depends on.

## Development

### Dev container

All tooling (PHP, Composer, PHPStan, PHP-CS-Fixer, MkDocs) runs inside the dev container. Start it once from the project root:

```bash
devcontainer up --workspace-folder .
```

Then run any make target with:

```bash
devcontainer exec --workspace-folder . make <target>
```

**Debugging:** The Xdebug port is **9003**. Configure your IDE or Xdebug client to connect to that port.

### Make targets

All targets must be run inside the dev container — the required tools are not available on the host.

| Command | Description |
|---|---|
| `make install` | Install Composer dependencies |
| `make test` | Run the test suite |
| `make cs` | Check code style (dry-run) |
| `make cs-fix` | Auto-fix code style |
| `make stan` | Run static analysis (PHPStan max) |
| `make check` | Run `cs + stan + test` |
| `make all` | Run `install + cs-fix + check` |
| `make docs-serve` | Serve the documentation site on port 8001 |

### Documentation site

The documentation site uses [MkDocs Material](https://squidfunk.github.io/mkdocs-material/). Dependencies are installed automatically when the dev container is created.

```bash
devcontainer exec --workspace-folder . make docs-serve
```

Then open **http://localhost:8001/php-mvc/** in your browser. The dev container forwards port 8001 automatically; if you use VS Code with the Dev Containers extension the browser opens on its own.

## Built with

- [PHPUnit](https://phpunit.de/) ^12.5 — test suite
- [PHPStan](https://phpstan.org/) ^2.4 — static analysis at max level
- [PHP-CS-Fixer](https://cs.symfony.com/) ^3.95 — code style
- [FakerPHP](https://fakerphp.org/) ^1.24 — test data generation
- [vfsStream](https://github.com/bovigo/vfsStream) ^1.6 — virtual filesystem for tests

## Contributing

Contributions are welcome. Please read [CONTRIBUTING.md](https://github.com/aseguragonzalez/php-mvc/blob/main/.github/CONTRIBUTING.md) and [CODE_OF_CONDUCT.md](https://github.com/aseguragonzalez/php-mvc/blob/main/.github/CODE_OF_CONDUCT.md) before opening a pull request.

## Security

See [SECURITY.md](https://github.com/aseguragonzalez/php-mvc/blob/main/.github/SECURITY.md) for the responsible disclosure process.

## License

[MIT License](LICENSE). Copyright (c) 2026 Alfonso Segura.
