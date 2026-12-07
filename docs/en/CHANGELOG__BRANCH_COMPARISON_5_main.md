# Breaking changes: 5 -> main

Compared: `5` (d2704e1) -> `main` (4dcaa32), generated 2026-12-07.

## Summary

`main` targets Silverstripe framework 6 only and rewrites the CSV import task to the new BuildTask/PolyOutput API, with different command-line arguments.

## Breaking changes

### PHP

- `Sunnysideup\UserformsCsvImport\Tasks\UserFormCSVImportTask` now uses the framework 6 task API.
  - `run($request)` is removed and replaced by `execute(InputInterface $input, PolyOutput $output): int`.
  - The `$segment` config static is replaced by `protected static string $commandName` (same value, `UserFormCSVImportTask`).
  - `$title` is now typed `protected string`. `$description` is now `protected static string`. Subclasses that override these with the old untyped or non-static form will break.
  - Fix: override `execute()`, not `run()`, and update property declarations.
- The command-line arguments changed. Positional arguments (`argv[2]`, `argv[3]`) are no longer read.
  - Use `--file=path/to/file.csv` (or `-f`) and `--form-id=123` instead.
  - Existing scripts or cron jobs that pass positional arguments will fail with "Please provide…" messages.
  - The task now returns a failure exit code when the file is missing, the form ID is invalid or the form is not found.
- The file path is now resolved with `realpath()` and must exist and be readable.
- Protected `output($message)` now returns `void` and writes through `PolyOutput`. Nothing is echoed outside of an execute run, because output is silent while `$polyOutput` is null. Subclasses overriding it need a compatible signature.
- `importFromArray()` now returns `bool` (the old version returned nothing). Overrides need a compatible return type.
- The new `getOptions()` method and `$polyOutput` property were added. Subclasses defining these names may conflict.
- The import behaves differently:
  - Values are SQL-escaped, so previously "working" raw SQL in CSV data is now stored escaped.
  - `ID` and `form-id` are cast to int.
  - File fields with malformed data, unsafe paths or a missing source file are skipped with a message instead of being imported.
  - The source files are now read from `Director::publicFolder()/assets/.protected`, not the relative `public/assets/.protected`.
  - `fgetcsv` now uses `escape: '\\'`.

### Composer

- `silverstripe/framework` constraint changed from `^4.0 || ^5.0` to `^6.0`. Silverstripe 4 and 5 sites can no longer install this module. Upgrade to framework 6.
- New required packages: `silverstripe/userforms` `^7.1` and `dnadesign/silverstripe-elemental-userforms` `^5.1`. These are now installed with the module and may conflict with your own constraints.
- The `bin` scripts were renamed from `bin/npm-build-userforms-csv-import.sh` and `bin/npm-watch-userforms-csv-import.sh` to `bin/sake-npm-build-userforms-csv-import.sh` and `bin/sake-npm-watch-userforms-csv-import.sh`. Any scripts that call the old names will break. (unconfirmed: the diff does not show whether the files themselves were renamed)
- The dev requirements were removed (`sswebpack_engine_only`, `ideannotator`, `phpunit`, `php_codesniffer`, `silverstripe/standards`, `phpstan/extension-installer`). This only affects development of this module.
