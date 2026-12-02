# Ausfallplan-Generator - Agent Rules

Guidance for coding agents working in this repository.

## Project shape

- CakePHP 5.x multi-tenant PHP application for childcare organizations. It manages schedules, children, sibling groups, waitlists, and generated absence-plan reports.
- Local development happens in `/var/www/Ausfallplan-Generator`. The Docker Compose stack is `docker/docker-compose.yml`; the app is normally available at `http://localhost:8080`.
- Use Docker Compose V2 syntax: `docker compose`, never `docker-compose`.
- Start the local stack with `bash run.sh`. Do not use `chmod +x` for scripts.
- Work locally by default. Only touch the production server when the user explicitly says server, online, deploy, or names the production host. Never deploy on your own.
- Production deployment is currently centered on `https://fairnestplan.z11.de/` and the PHP-FPM user `w-fairnestplan-z11-de`. Treat this as sensitive infrastructure context, not as permission to access the server.

## Current schedule and waitlist context

- `dev/Ausfallplan-Restrukturierung-Plan.md` is the source of truth for the pending schedule/waitlist restructuring. Read it before changing schedule, report, waitlist, child, or PDF/grid rendering logic.
- Do not assume the restructuring is implemented. Verify the current code before changing it.
- Existing capacity is `capacity_per_day` ("Max. Kinder pro Tag"). Do not add a second capacity setting.
- Planned child weighting is:

```text
weight = care_multiplier * (is_integrative ? 2 : 1)
```

- Counting children in the existing report logic: a normal child counts as 1 Zaehlkind, an integrative child counts as 2 Zaehlkinder. The sum is shown below the waitlist in reports.
- The session key `activeScheduleId` stores the active schedule. It is written when schedules are added/edited/selected and read when children are created, so new children can be assigned to the active schedule automatically.

## Deployment hazards and facts

- Before any deployment, inspect `dev/deploy.sh`. In the last verified state it still contained a hardcoded `git reset --hard 8c1fed22` before `git pull`. If that is still present, do not run the script blindly; ask before removing or changing it.
- Production deployment must install from `composer.lock` with `composer install`, not resolve new dependencies with `composer update` on the server.
- The server previously reported PHP `8.6.0alpha1`, which caused dependency resolution failures. The current workaround in `dev/deploy.sh` is `--ignore-platform-req=php`.
- After deployment, files must belong to the PHP-FPM user `w-fairnestplan-z11-de`.
- The access-denied incident was caused by an outdated FPM `open_basedir`/pool configuration for the current webroot, not by file ownership alone. `dev/deploy.sh` therefore contains an `fpm-pool-ensure.sh` step and an nginx reload.

## Database and migrations

- Never fix migration problems with manual `ALTER TABLE`, direct `sqlite3`/`mysql` schema edits, or ad hoc production schema changes.
- If a migration is marked applied but the schema object is missing, roll back to the previous migration, fix the migration, run it again, and verify the real database schema.
- Use `Migrations\BaseMigration`, not `Migrations\AbstractMigration`, when creating or fixing migrations.
- Use the CakePHP/Phinx Table API (`$table->addColumn(...)->update()` or `->create()`). Do not use raw `$this->execute('ALTER TABLE ...')` in migrations.
- After every migration, update `dev/database_structure.sql` and keep it in the same commit as the migration.
- After adding or changing columns, clear the CakePHP model cache before testing or debugging entity persistence: `docker compose -f docker/docker-compose.yml exec -T -u www-data app bin/cake cache clear_all`. A stale cached table schema can silently drop the new field during `patchEntity()`/save even when the database column exists.
- Run migrations as the container root user because `config/Migrations/schema-dump-*.lock` is host-owned and `www-data` cannot rewrite it. Immediately repair cache ownership afterwards:

```bash
docker compose -f docker/docker-compose.yml exec -T app bin/cake migrations migrate
docker compose -f docker/docker-compose.yml exec -T app chown -R www-data:www-data tmp/cache
docker compose -f docker/docker-compose.yml exec -T -u www-data app bin/cake cache clear_all
```

Schema export command:

```bash
docker compose -f docker/docker-compose.yml exec -T db mysqldump \
  -u root -proot_secret \
  --no-data \
  --skip-comments \
  --compact \
  ausfallplan > dev/database_structure.sql
```

## Editing and Docker permissions

- Do not edit files inside the Docker container as a convenient workaround. That hides permission problems and makes changes harder to inspect.
- `docker compose exec app` runs as root by default in this project. For commands that write `tmp/cache`, use `-u www-data`; otherwise generated cache files become root-owned and Apache can no longer write them.
- If a permission error occurs, fix ownership or permissions first, then edit the file normally.
- Typical ownership repair inside the container:

```bash
docker compose -f docker/docker-compose.yml exec -T app chown $(id -u):$(id -g) templates/Waitlist/index.php
```

- If editing through Docker is truly unavoidable, explicitly report the exact file, reason, and method at the end of the task.
- PHP `error_log()` output goes to the Apache error log inside the app container, not primarily to `logs/error.log`:

```bash
docker compose -f docker/docker-compose.yml exec -T app tail -100 /var/log/apache2/error.log
```

## Verification expectations

- At the end of every coding task, run the quick PHPUnit sanity test:

```bash
docker compose -f docker/docker-compose.yml exec -T -u www-data app vendor/bin/phpunit --do-not-cache-result tests/TestCase/QuickTest.php
```

- Before any commit containing code changes, run the full PHPUnit suite with HTML coverage and fix every error, failure, and warning before committing:

```bash
docker compose -f docker/docker-compose.yml exec -T -u www-data app vendor/bin/phpunit --do-not-cache-result --coverage-html coverage
```

- Never treat a hanging or timing-out test as normal. Debug the root cause.
- If you create or modify a Playwright test, keep working on it until it passes or report a concrete blocker with evidence.

## Playwright rules

- Use Chromium only for this project. Do not install or run Firefox/WebKit for the local suite.
- Always wrap Playwright commands in `timeout`.
- Example single-test command:

```bash
timeout 120 npx playwright test tests/e2e/<test-file>.spec.js --project=chromium
```

- Current `playwright.config.js` explicitly uses `/usr/bin/chromium-browser`. A repo-local browser cache also exists at `playwright-browsers/`; verify the active configuration before changing browser paths or setting `PLAYWRIGHT_BROWSERS_PATH`.
- Every Playwright test file needs a header comment with the test name, tested behavior, and exact run command.
- Use explicit waits and real UI text. For German UI flows, use German labels such as `Absenden`, not English defaults such as `Submit`.
- After translation/locale changes, use a fresh login/session in browser tests; cache clearing alone is not always enough.

## Localization

- Use English base strings in code and translation calls.
- Maintain German translations in `resources/locales/de_DE/default.php`.
- Do not hardcode German-only strings in templates or controllers when the text is user-facing.

## Shell and command reliability

- Always use `timeout` for curl/wget and other HTTP requests. Simple requests: about 5 seconds; login plus follow-up: about 10 seconds; complex chains: about 15 seconds.
- Use `timeout` for simple git commands where practical so a hanging command does not block the session.
- `run.sh` checks ports 8080 and 3306. Docker port conflicts must be detected with `docker ps --filter publish=<port>` because unprivileged `lsof` can miss `docker-proxy` processes.

## Git rules specific to this project

- Commit messages must be in English.
- Never run `git push` without an explicit user instruction.
- Do not commit merely because a change looks finished. Prove it with the relevant tests first.
- The global user rules still decide whether the agent may commit at all; when in doubt, only propose a commit message.
