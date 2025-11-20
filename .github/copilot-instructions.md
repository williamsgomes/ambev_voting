## Purpose

This file gives short, actionable guidelines to AI coding agents working in this repository so they become productive quickly.

## Quick context — what this repo is

- A Drupal-based CMS located under the `cms/` folder. The public webroot is `cms/web/` and Drupal core lives in `cms/web/core`.
- PHP dependencies are managed with Composer from `cms/composer.json` and the runtime autoloaders are `cms/vendor/autoload.php` and `cms/web/autoload.php`.

## Where to look first (major entry points)

- `cms/composer.json` — project-level dependencies and scripts.
- `cms/web/index.php` — the Drupal front controller.
- `cms/web/sites/` — site configuration and `settings.php` locations.
- Modules: `cms/web/modules/` (this project places custom modules under `cms/web/modules/contrib/custom/` — note this non-standard nesting).
- Themes: `cms/web/themes/` and installation profiles in `cms/web/profiles/`.

## Developer workflows & commands

Use the `cms` subfolder as the project root for composer/drush tasks.

- Install dependencies:

  - cd into the project: `cd cms`
  - `composer install`

- Drush (bundled via Composer):

  - Clear cache: `vendor/bin/drush cr`
  - Run DB updates: `vendor/bin/drush updb -y`

- Run PHP unit tests (if present):

  - `vendor/bin/phpunit` (run from `cms/`). If a `phpunit.xml` file exists in a module or repo root, use it.

If you need to run PHPStan/PHPCS or other static checks, follow `composer.json` scripts in `cms/` if available.

## Project-specific patterns and conventions

- Custom modules are stored under `cms/web/modules/contrib/custom/` (contrary to the more common `modules/custom/`). Always confirm the path before editing or adding a module.

- Update hooks use numeric suffixes in the module install file. Example: `ambev_voting_update_9001()` in `cms/web/modules/contrib/custom/ambev_voting/ambev_voting.install` demonstrates:
  - Using `\Drupal::database()` and the schema API to make schema changes.
  - Adding unique keys with `$schema->addUniqueKey()` for data consistency. When changing schema, prefer writing an update hook rather than altering data manually.

- Database changes should follow the pattern in existing modules: check table existence (`$schema->tableExists()`), guard index creation with `$schema->indexExists()`, then call `$schema->addUniqueKey()` or similar.

- Naming: prefer snake_case for DB fields and use the module name as the prefix for schema keys and functions (e.g., `ambev_voting_update_9002`).

## Integration points & external deps

- Composer-managed PHP packages (vendor/) — do not edit `vendor/` directly. Use `composer require` or update `cms/composer.json`.
- Drush is available via `vendor/bin/drush` (use it rather than a globally-installed drush unless necessary).
- Third‑party modules under `cms/web/modules/contrib/` are Composer-managed; custom local modules are under the `contrib/custom` folder as noted.

## Tests, CI and common pitfalls

- There is no repository-level `.github/copilot-instructions.md` to merge from — this file is the canonical quick guide.
- Check for module-level tests under `*/tests/` (many recipe and module folders include a `tests/` subfolder). Run them via `vendor/bin/phpunit --configuration <module>/phpunit.xml` where applicable.
- Watch out for path assumptions: tooling or scripts that expect `modules/custom` may fail — confirm paths before scripting changes.

## Examples to reference

- Example update hook: `cms/web/modules/contrib/custom/ambev_voting/ambev_voting.install` — search for `update_900` to find other update hooks and follow their guards and schema usage.
- Composer entry: `cms/composer.json` — check for project scripts and autoload rules.

## What AI agents should do (concrete rules)

1. When editing code, follow existing module patterns (function names, update hook style, use of `\Drupal::database()`), and update or add tests in the corresponding `tests/` folder.
2. For schema changes, create an update hook (follow the numeric suffix pattern) and include guards that check table/index existence before mutating.
3. Run `composer install` and `vendor/bin/drush cr` after dependency or configuration changes; include notes in PRs if the DB needs `updb`.
4. When adding or moving modules, update any path-sensitive scripts and mention the exact `cms/web/modules/...` path in the PR description.

## If something is ambiguous

- Ask for precise environment information: the database credentials (in `cms/web/sites/*/settings.php`) and whether the CI runner uses the same `cms/` working dir.

---
If any part of this file is unclear or you'd like more detail for CI/test scripts or example PR templates, tell me what to expand.
