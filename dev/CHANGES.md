# Change Log

## Dec 8, 2026 14:30 - Best-of-50 First-on-Waitlist Optimization

- The first-on-waitlist assignment now simulates 50 greedy passes with different tie-breaking randomness and keeps the pass with the smallest squared deviation from the proportional target counts. The single greedy pass was short-sighted: depending on the seed some children came up twice while the sibling group or other children never came up, although a balanced assignment existed. The result is deterministic per seed. Also added the missing German translations for Display Name and Postal Code in the child forms.


## Dec 8, 2026 14:10 - Compact Mode Uses Two Columns on Screen

- The compact first-waitlist report mode now renders the day grid in two columns on screen too, matching the portrait print layout, instead of spreading the small boxes across four columns. The explanation box spans both columns in compact mode.


## Dec 8, 2026 13:50 - Explanation Box Uses Full Width for Single Free Columns

- In the full children-per-day report the explanation box now spans all four columns on a new row when the last day row has only one free column left, instead of squeezing into that column and overlapping the sidebar. Two- and three-column remainders still render next to the last day boxes. The explanation-wide CSS hack is removed.


## Dec 8, 2026 13:00 - Balanced First-on-Waitlist Distribution

- The first-on-waitlist assignment now balances counts instead of following a fixed rotation: each day the eligible child furthest behind its target weight is picked, so every child ends up first equally often, or as equally as possible. Sibling groups count with their family size, a group of two comes up twice as often as a single child. The waitlist sidebar keeps its deliberate waitlist_order sorting. The seed influences tie-breaking between equally ranked candidates, without a seed ties follow the waitlist order. Verified with the real plan: 10 days, every single child exactly once, the sibling group exactly twice.


## Dec 8, 2026 12:30 - Seed Controls the Waitlist Order Too

- With a configured seed the waitlist order in the report now follows the shuffled unit order instead of waitlist_order. The first-on-waitlist rotation and the waitlist sidebar use the same seed-controlled order, so both change together when the seed changes. Without a seed everything stays in waitlist_order as before.


## Dec 8, 2026 12:05 - Continuous First-on-Waitlist Rotation

- The first-on-waitlist assignment no longer uses a deferred queue. Children already assigned to a day are skipped in the continuous rotation and lose that turn, matching the documented waitlist process. The deferred queue had starved children at the end of the list: in the real plan Cornell never came up in 10 days while others came up twice.

## Dec 8, 2026 12:00 - Seed Controls the Plan Arrangement

- The shuffle seed now controls the order of children in the plan instead of the animal names. When a seed is set, the child units are shuffled reproducibly before the day rotation is generated, so the same seed always produces the same plan and different seeds produce different plans. Animal name shuffling is fully random again, and the seed field moved from the day names section into the main schedule settings.


## Dec 8, 2026 10:30 - Configurable Shuffle Seed in Schedule Settings

- Schedule settings now offer an initial seed field in the day names section. The seed is sent with the shuffle request, stored on the schedule, and seeds the random number generator before shuffling, so the same seed always produces the same animal name order. Clearing the field returns to fully random shuffles. Migration 20261208100000_AddShuffleSeedToSchedules adds the nullable shuffle_seed column.

## Dec 8, 2026 10:00 - Sibling Group Label for First-on-Waitlist Days

- On days where a sibling-group child is first in line from the waitlist, the day footer now shows the sibling group label instead of the child name. CSV export, Excel export, and the report grid output use the same label. The waitlist itself is unchanged.


## Dec 7, 2026 10:15 - Explanation Width in Full Mode

- The explanation box in the full children-per-day report now extends beyond the grid only when it spans a single column. Two- and three-column boxes stay inside their grid columns instead of overlapping the sidebar.

## Dec 7, 2026 10:10 - Explanation Paragraph Margin

- The explanation paragraph in the report now uses a 0.5rem bottom margin instead of the 2.5rem milligram framework default.

## Dec 7, 2026 10:05 - Larger Sidebar Child Names

- Child names in the waitlist and always-at-end sidebar boxes now render at 14px.

## Dec 7, 2026 09:59 - Pair Children Note in Explanation

- The report explanation box now shows a pair-children note with the same orange left bar and yellow background as sibling group blocks in the waitlist. The note appears only when the waitlist contains sibling groups.

## Dec 7, 2026 09:56 - Waitlist Table Fixes

- The always-at-end table now uses the same Z column header as the waitlist above it.
- Sibling group blocks no longer add extra right padding, so grouped entries align with the rest of the waitlist; only the orange left bar remains as the visual group marker.

## Dec 7, 2026 09:52 - Capacity in Explanation Text

- The report explanation text now names the configured capacity: "The maximum number of counting children of X" uses the schedule's capacity_per_day value in both the English base string and the German translation.

## Dec 7, 2026 09:45 - Portrait Print for Compact Report Mode

- In compact first-waitlist mode, print/PDF output now uses portrait orientation with only 2 day columns instead of 4, and the explanation box spans both columns. Screen preview and the full children-per-day mode are unchanged.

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
