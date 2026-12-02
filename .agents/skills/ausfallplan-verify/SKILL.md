---
name: ausfallplan-verify
description: Verification and migration traps for the Ausfallplan-Generator CakePHP app - schema cache clearing after migrations, focused PHPUnit commands, report display checks.
---

# Skill: ausfallplan-verify

## CakePHP schema cache after migrations

After adding or changing database columns, clear the CakePHP model cache before testing or debugging entity persistence:

```bash
docker compose -f docker/docker-compose.yml exec -T -u www-data app bin/cake cache clear_all
```

Verified trap: a stale cached `schedules` table schema can silently drop a newly added field during `patchEntity()`/save even when the column already exists in both the development and test databases. Symptom: an edit-form POST appears successful, but the new boolean remains unchanged and conditional rendering keeps using the old behavior.

## Docker user and cache ownership

`docker compose exec app` runs as root by default in this project. Commands that write `tmp/cache` must use `-u www-data`; otherwise translation and model cache files become root-owned and Apache serves `Permission denied` warnings followed by headers-already-sent warnings. Repair existing cache ownership with:

```bash
docker compose -f docker/docker-compose.yml exec -T app chown -R www-data:www-data tmp/cache
```

Run PHPUnit as `www-data` and disable the PHPUnit result cache, because `.phpunit.cache` inside the container is root-owned:

```bash
docker compose -f docker/docker-compose.yml exec -T -u www-data app vendor/bin/phpunit --do-not-cache-result tests/TestCase/QuickTest.php
```

Migrations are the exception to the `www-data` rule: they must run as container root because `config/Migrations/schema-dump-*.lock` is host-owned and `www-data` cannot rewrite it. Migrations can recreate root-owned model cache files, so use this sequence:

```bash
docker compose -f docker/docker-compose.yml exec -T app bin/cake migrations migrate
docker compose -f docker/docker-compose.yml exec -T app chown -R www-data:www-data tmp/cache
docker compose -f docker/docker-compose.yml exec -T -u www-data app bin/cake cache clear_all
```

## Useful verification commands

Focused report display test:

```bash
docker compose -f docker/docker-compose.yml exec -T -u www-data app vendor/bin/phpunit --do-not-cache-result tests/TestCase/Controller/SchedulesControllerReportDisplayTest.php
```

Quick sanity test:

```bash
docker compose -f docker/docker-compose.yml exec -T -u www-data app vendor/bin/phpunit --do-not-cache-result tests/TestCase/QuickTest.php
```
