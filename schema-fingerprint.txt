# L8.2B.3B – SQLite baseline activation

The 89 historical PHP migrations are preserved in `database/migrations-archive`. Laravel normally discovers only `database/migrations`, where the new baseline is the only migration at the time of this change. Do not execute the archived migrations against an existing application database.

The schema is the previously verified `database/baseline/aurora-sqlite.sql`: 62 application tables and 67 explicit indexes. `schema-fingerprint.txt` records the SHA-256 of sorted SQLite schema SQL statements, excluding SQLite internal objects and the Laravel migration repository. The archive manifest contains the 89 actual filenames, including the locally renamed cleanup migration.

- Empty SQLite database: create the schema transactionally, verify the fingerprint, then load the frozen 574 reference rows (4 coin settings, 35 mascot items, 1 translation group, 534 translations). IDs and all business values are preserved; timestamps are generated at installation, as in the original migrations. This is compatibility data, not the final deployment catalog.
- Existing SQLite database: require all 89 legacy migration names in its migration repository, verify the schema fingerprint and foreign keys, then allow Laravel to record the baseline. Do not insert or update application data. Older additional historical names are allowed and retained.
- Partial or divergent DB: reject without silently creating missing tables or deleting anything. The baseline intentionally has no destructive rollback; restore a verified database backup and corresponding code revision to revert. Future incremental migrations can have their own rollback logic.
- The current implementation is SQLite-specific. Other database engines are not claimed to be supported by this baseline.

Run `php vendor/bin/phpunit tests/audit/BaselineActivationTest.php`, then the ordinary full PHPUnit suite and PHPStan. The explicit legacy schema/data audit tests still target the archived migration path; the cleanup regression test loads the archived cleanup migration directly. The E2E copy includes `database/baseline`.

Only after tests pass, back up the normal SQLite database and run `php artisan migrate` on that database. No `migrate:fresh`, `migrate:reset`, `migrate:rollback`, or `db:seed` on the working database. Do not commit raw exports, backups, installer or staging folder. The final production seeders and catalog asset normalization are separate subsequent work.
