# Upgrading to Silverstripe CMS 6

## Requirements

⚠️ **BREAKING CHANGE:** `silverstripe/framework` is now `^6.0`. Support for 4.x and 5.x is dropped.

- `sunnysideup/sswebpack_engine_only` (dev) now tracks `dev-main` instead of `5.x-dev`.
- `phpunit/phpunit` is removed from `require-dev`. Use the version supplied by the Silverstripe 6 recipe/dev dependencies.
- `silverstripe/userforms` (`^7.1`) and `dnadesign/silverstripe-elemental-userforms` (`^5.1`) are now required in `composer.json`, because `UserFormCSVImportTask` depends on both.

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
- Run the task via `vendor/bin/sake tasks:UserFormCSVImportTask --file=path/to/file.csv --form-id=123` (the command name replaces the old URL segment). Remove any `dev/tasks/UserFormCSVImportTask` references.
- ⚠️ **BREAKING CHANGE:** the CSV path and form ID are now the `--file` (`-f`) and `--form-id` options, replacing the positional `$_SERVER['argv']` arguments.

## PHP changes

- `fgetcsv()` now passes `escape: '\\'` explicitly, because the default is deprecated in PHP 8.4. Behaviour is unchanged. This requires PHP 8.0+ for named arguments.

## Scripts (`bin`)

⚠️ **BREAKING CHANGE:** the `composer.json` `bin` entries are renamed:

- `bin/npm-build-userforms-csv-import.sh` → `bin/sake-npm-build-userforms-csv-import.sh`
- `bin/npm-watch-userforms-csv-import.sh` → `bin/sake-npm-watch-userforms-csv-import.sh`

Update any build scripts, CI jobs or docs that call the old names.
