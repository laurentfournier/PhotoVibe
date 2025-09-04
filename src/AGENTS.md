# AGENTS Instructions — Source PHP

- Declare `declare(strict_types=1);` at the top of every file.
- Follow PSR-12 and `.editorconfig`; namespaces align with the directory tree.
- Favor dependency injection; avoid direct container access.
- Any Doctrine entity change ⇒ `php bin/console make:migration` and commit the migration.
- Add or update corresponding tests in `tests/`.
- Run `./vendor/bin/phpunit` before each commit.
