# Upgrading to Silverstripe CMS 6

## Requirements

⚠️ **BREAKING CHANGE:** `silverstripe/framework` is now `^6.0`. Support for 4.x and 5.x is dropped.

- `sunnysideup/sswebpack_engine_only` (dev) now tracks `dev-main` instead of `5.x-dev`.
- `phpunit/phpunit` is removed from `require-dev`. Use the version supplied by the Silverstripe 6 recipe/dev dependencies.

**🚨 CRITICAL REVIEW REQUIRED: `composer.json` does not require `silverstripe/userforms` or `dnadesign/silverstripe-elemental-userforms`, although `UserFormCSVImportTask` depends on both. Add them to `require` manually (with Silverstripe 6-compatible constraints).**

## BuildTask API changes (`UserFormCSVImportTask`)

⚠️ **BREAKING CHANGE:** the task is ported to the Silverstripe 6 `BuildTask` API. If you extend or call this task, update your code:

| Before | After |
| --- | --- |
| `protected $title` | `protected string $title` |
| `protected $description` | `protected static string $description` |
| `private static $segment` | `protected static string $commandName` |
| `public function run($request)` | `protected function execute(InputInterface $input, PolyOutput $output): int` |

- Required imports: `Symfony\Component\Console\Input\InputInterface`, `SilverStripe\PolyExecution\PolyOutput`, `Symfony\Component\Console\Command\Command`.
- `execute()` must return an int. Missing arguments now return `Command::FAILURE`; a completed run returns `Command::SUCCESS`. Update any scripts that relied on the previous silent `return`.
- Run the task via `sake tasks:UserFormCSVImportTask` (the command name replaces the old URL segment). Remove any `dev/tasks/UserFormCSVImportTask` references.

**🚨 CRITICAL REVIEW REQUIRED: the task still reads `$_SERVER['argv']` directly and uses positional indexes (`argv[2]`, `argv[3]`). Under `sake` these positions may not match the new command invocation. Verify the arguments are received correctly, or move to `InputInterface` options via `getOptions()`.**

## Security fixes

- Values inserted by the raw SQL in the task are now escaped with `Convert::raw2sql()`, and IDs are cast to `(int)`. This closes an SQL injection hole.

**🚨 CRITICAL REVIEW REQUIRED: `makeFileObjects` builds file paths from CSV content without sanitising it (path traversal). Only run the task with trusted CSV files, or add validation before using it in any non-CLI/admin context.**

## PHP changes

- `fgetcsv()` now passes `escape: '\\'` explicitly, because the default is deprecated in PHP 8.4. Behaviour is unchanged. This requires PHP 8.0+ for named arguments.

## Scripts (`bin`)

⚠️ **BREAKING CHANGE:** the `composer.json` `bin` entries are renamed:

- `bin/npm-build-userforms-csv-import.sh` → `bin/sake-npm-build-userforms-csv-import.sh`
- `bin/npm-watch-userforms-csv-import.sh` → `bin/sake-npm-watch-userforms-csv-import.sh`

Update any build scripts, CI jobs or docs that call the old names.
