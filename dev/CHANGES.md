# Change Log

## Dec 7, 2026 09:36 - Schedule Custom Text and Idempotent run.sh

- Added the nullable `custom_text` column to schedules with migration, schema export, entity mapping, validation, and a textarea in the schedule edit form. The text is rendered below the waitlist in the report, in preview and print output.
- Made `run.sh` idempotent: ports published by the project's own containers no longer trigger the interactive conflict prompt, the stop-everything step was removed so existing containers are reused, and the Docker daemon start now uses `pkexec` instead of `sudo`.
- Added integration coverage for custom text persistence, report rendering below the waitlist, and absence of the element when the field is empty.

## Dec 2, 2026 10:03 - Sibling Waitlist Rotation

- Corrected first-on-waitlist rotation for sibling groups: the first sibling in waitlist order represents the whole group once per group member, while other siblings never receive their own first-on-waitlist slot.
- Replaced the start-index search and post-processing swap logic with a deterministic rotation that starts at the top of the waitlist and gives children skipped because they were already assigned to a day priority on following days.
- Rendered the report waitlist with sibling groups as a highlighted visual block: each sibling appears once with its own counting weight, while only the first sibling occupies the group's rotation slots.
- Applied the same grouped waitlist display to the grid, CSV, and Excel report outputs.
- Added service and controller integration coverage for the reported Nahla/Ziya distribution case and the grouped report sidebar rendering.

## Dec 2, 2026 06:52 - Compact First-Waitlist Mode

- Changed the `show_only_first_waitlist_child` database default so newly created schedules use the compact report mode unless the option is disabled later.
- In compact mode, day sums are no longer rendered, day boxes shrink to their remaining content, and the first-on-waitlist child uses double-sized report typography.
- In compact mode, the explanation textbox is rendered below the day grid as a four-column-wide cell instead of extending sideways from the last day row.
- Documented the migration ownership sequence: migrations run as container root for the schema-dump lock, followed by cache ownership repair and cache clearing as `www-data`.

## Dec 2, 2026 06:24 - Cache Permission Repair

- Repaired root-owned CakePHP translation/model cache files under `tmp/cache` by restoring `www-data` ownership.
- Documented that Docker exec commands writing cache files must run as `www-data`; PHPUnit commands use `--do-not-cache-result` because the container-local PHPUnit result cache is root-owned.

## Dec 2, 2026 06:01 - Report Display Option

- Added the schedule option `show_only_first_waitlist_child` to hide assigned children-per-day rows in the plan preview and print/PDF output while keeping first-on-waitlist children and sidebar waitlist counts unchanged.
- Added a CakePHP migration, entity/table mapping, edit-form checkbox, German translations, schema export update, and focused controller integration tests.
- Documented the model-cache trap after schema migrations in `AGENTS.md`.

## Dec 2, 2026 05:46 - Agent Rules Migration Started

- Created `AGENTS.md` from the latest Ausfallplan Generator Windsurf session and project memories.
- Captured migration, testing, Docker permission, deployment, localization, and schedule restructuring rules for future agent sessions.

## Oct 22, 2025 06:17 - Initial Concept Complete

**Created complete project documentation**

### Files Created

1. ✅ `README.md` - Main project overview
2. ✅ `dev/CONCEPT.md` - Implementation concept
3. ✅ `dev/IMPLEMENTATION_CHECKLIST.md` - 10-week task breakdown
4. ✅ `STATUS.md` - Project status
5. ✅ Fixed encoding in `dev/README.md`

### Project Status

- ✅ Architecture defined
- ✅ Docker environment designed
- ✅ Database schema complete
- ✅ Testing strategy defined
- ✅ CI/CD pipeline planned
- ✅ Deployment strategy ready
- ✅ All documentation in English

**Ready for implementation!**
