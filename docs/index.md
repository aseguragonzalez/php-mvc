# PHP MVC

**This package is abandoned: it gets no more features, fixes or security updates.** Existing versions stay available on Packagist.

[![CI](https://github.com/aseguragonzalez/php-mvc/actions/workflows/ci.yml/badge.svg)](https://github.com/aseguragonzalez/php-mvc/actions/workflows/ci.yml)
[![Latest Version](https://img.shields.io/packagist/v/aseguragonzalez/php-mvc.svg)](https://packagist.org/packages/aseguragonzalez/php-mvc)
[![PHP Version](https://img.shields.io/packagist/php-v/aseguragonzalez/php-mvc.svg)](https://packagist.org/packages/aseguragonzalez/php-mvc)
[![License](https://img.shields.io/github/license/aseguragonzalez/php-mvc.svg)](https://github.com/aseguragonzalez/php-mvc/blob/main/LICENSE)

Lightweight PHP 8.4+ MVC framework. Provides a PSR-7/PSR-15 web layer, a CLI scaffolding tool, and optional modules for database migrations, background tasks, and authentication.

## Features

- **PSR-7 / PSR-15** — bring your own HTTP foundation; the framework adapts to your stack.
- **Typed routing** — path parameters coerced to `int`, `float`, `string`, or validated UUID.
- **Auto-escaped views** — `{{var}}` is HTML-escaped by default; raw HTML requires `{{{var}}}`.
- **Cookie-based auth** — sign-up, sign-in, password reset, and session refresh use cases included.
- **Database migrations** — timestamped MySQL script folders with rollback scripts and a rollback test.
- **Background tasks** — SQL-backed task queue with cron or in-process worker modes.
- **Asset bundling** — merge and minify JS/CSS with a single CLI command.
- **PHPStan max** — strictly typed throughout.

## Installation

```bash
composer require aseguragonzalez/php-mvc php-di/php-di monolog/monolog nyholm/psr7
```

Requires **PHP 8.4** and **Composer**. The last three packages are what `mvc create-app` generates code for; see [Installation](getting-started/installation.md).

## Where to start

- [Installation](getting-started/installation.md) — requirements, install, verify.
- [Quickstart](getting-started/quickstart.md) — scaffold an app, run it, add a page.
- [Architecture](core-concepts/architecture.md) — understand how the modules fit together.
- [CLI Reference](cli/reference.md) — every `mvc` command in one place.

## License

[MIT License](https://github.com/aseguragonzalez/php-mvc/blob/main/LICENSE).
Copyright (c) 2026 Alfonso Segura.
