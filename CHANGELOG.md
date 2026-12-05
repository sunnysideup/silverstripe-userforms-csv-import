# Changelog

## [Unreleased] — from 2b10458 to 7f18b92 (2026-12-05)

### Changed
- Prepared the module for Silverstripe 5: the development-only webpack helper dependency now points at its `5.x-dev` line instead of `dev-master`.
- Tidied the CSV import task. The logic is restructured to exit early on missing arguments and to skip unknown fields, with no intended change in behaviour. Unused code and an unneeded import were removed.
- Reformatted `composer.json` (2-space indentation, trailing newline). This is cosmetic only.

### Dependencies
- `sunnysideup/sswebpack_engine_only` (dev only): `dev-master` -> `5.x-dev`.
- No major version bumps. The `silverstripe/framework` constraint is unchanged (`^4.0 || ^5.0`).

### ⚠️ Review carefully
- The import task builds raw SQL by concatenating CSV values (IDs, dates, field values) directly into queries. This was already the case and the refactor did not change it. Because a quote in the CSV data would break or alter the queries, only import trusted files.
- The task writes directly to the `SubmittedForm` and `SubmittedFormField` tables with explicit IDs, so check the refactored task against a non-production copy of the data before running it on live data.
