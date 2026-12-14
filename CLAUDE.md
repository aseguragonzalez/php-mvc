# CLAUDE.md

`aseguragonzalez/php-mvc`: a PHP MVC framework published to Packagist, with the `mvc` CLI (`bin/mvc`). Its public
classes, CLI and generated scaffold are contracts for the apps built on it.

## Environment and checks

Run `make`, `composer` and `pre-commit` inside the devcontainer (`devcontainer up --workspace-folder .`, then
`devcontainer exec --workspace-folder . make <target>`): the host has no PHP or Composer. `git` and `gh` run on the
host.

- The devcontainer runs PHP 8.5; CI and PHPStan (`phpVersion`) target 8.4. Don't use 8.5-only features.
- CI runs `make audit` before `make cs`, `make stan` and `make test`; `make check` leaves the audit out.
- PHPStan runs at `max` with no baseline: fix findings instead of adding one, and give any new inline ignore its
  reason.
- Tests need no database: SQL repositories and schema executors are tested against `createMock(\PDO::class)`.
- `composer.json` maps `PhpMvc\` to several `src/` subfolders, so the subfolder isn't part of the namespace
  (`src/Web/Actions/` is `PhpMvc\Actions`); see `docs/core-concepts/architecture.md`.
- Runtime `require` stays at PHP and the PSR interfaces: every dependency lands in every app built on the framework,
  so a new one needs the maintainer's agreement.

## Docs

`docs/` holds the user guides Composer installs with the package; the `claude-plugin/` skill indexes them for apps.
When a change alters what a guide describes, update the guide in the same pull request.

## Releases

semantic-release tags a release on every push to `main`; Packagist installs the tag's dist, filtered by
`.gitattributes` `export-ignore`. `main` only squash-merges with the pull request title as the whole commit message, so
pick the title's type by what reaches the dist:

- `fix:` / `feat:`: `src/` or `bin/` behaviour changed.
- `fix:`: shipped docs changed (`docs/**/*.md`), so they reach apps in a patch release.
- `docs:`: `README.md`, `CLAUDE.md`, or files the dist excludes. `README.md` ships too, but the plugin skill doesn't
  read it and a README-only change goes out with the next release.
- `chore:` for `.claude/`, `claude-plugin/` and `.devcontainer/` (export-ignored); `ci:`, `build:`, `test:`,
  `refactor:` don't release. `perf:` releases a patch.

A breaking change doesn't release as major today: `.releaserc.json` uses the default `angular` preset, which ignores
`!` in `feat!:`, and the squash commit has no body, so a `BREAKING CHANGE` footer never reaches `main`. Ask the
maintainer before merging one.

Bump `claude-plugin/.claude-plugin/plugin.json` `version` whenever the skill changes: installed plugins are cached by
version.
