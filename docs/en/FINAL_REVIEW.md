## Fixed
- src/Tasks/UserFormCSVImportTask.php: `return;` in `execute(): int` replaced with `Command::FAILURE` (would be a fatal TypeError).
- src/Tasks/UserFormCSVImportTask.php: CSV values, ID, form ID now cast/escaped (`Convert::raw2sql`) in raw INSERT queries (SQL injection).
- composer.json: `bin` entries pointed at non-existent files; now `sake-npm-*` scripts.

## ⚠️ Upgrade work still to do
- composer.json: does not require `silverstripe/userforms` / `dnadesign/silverstripe-elemental-userforms`, which the task uses.
- src/Tasks/UserFormCSVImportTask.php: reads `$_SERVER['argv']` directly; should use `InputInterface` options via `getOptions()`.
- src/Tasks/UserFormCSVImportTask.php: `makeFileObjects` builds file paths from CSV content without sanitising (path traversal); task is CLI/admin only.
