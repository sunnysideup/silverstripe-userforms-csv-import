<?php

namespace Sunnysideup\UserformsCsvImport\Tasks;

use DNADesign\ElementalUserForms\Model\ElementForm;
use SilverStripe\Assets\File;
use SilverStripe\Assets\Storage\AssetStore;
use SilverStripe\Control\Director;
use SilverStripe\Core\Convert;
use SilverStripe\Dev\BuildTask;
use SilverStripe\ORM\DB;
use SilverStripe\PolyExecution\PolyOutput;
use SilverStripe\UserForms\Model\Submission\SubmittedForm;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

class UserFormCSVImportTask extends BuildTask
{

    protected string $title = 'UserForm CSV Import Task';

    protected static string $description = 'Import UserForm submissions from a CSV file (requires an ID column, intended for elemental forms)';

    protected static string $commandName = 'UserFormCSVImportTask';


    protected ?PolyOutput $polyOutput = null;

    public function getOptions(): array
    {
        return [
            new InputOption('file', 'f', InputOption::VALUE_REQUIRED, 'Path to the CSV file to import'),
            new InputOption('form-id', null, InputOption::VALUE_REQUIRED, 'ID of the ElementForm the submissions belong to'),
        ];
    }

    protected function execute(InputInterface $input, PolyOutput $output): int
    {
        $this->polyOutput = $output;
        $file = (string) $input->getOption('file');
        if ($file === '') {
            $this->output('Please provide a CSV file path using --file=path/to/file.csv');
            return Command::FAILURE;
        }
        $realFile = realpath($file);
        if ($realFile === false || ! is_file($realFile) || ! is_readable($realFile)) {
            $this->output('CSV file not found or not readable: ' . $file);
            return Command::FAILURE;
        }
        $formID = (int) $input->getOption('form-id');
        if ($formID < 1) {
            $this->output('Please provide a form ID using --form-id=123');
            return Command::FAILURE;
        }
        $this->output('IMPORTING: ' . $realFile);
        $csvMap = $this->importCSV($realFile);
        $this->makeRoom($csvMap);
        if (! $this->importFromArray($csvMap, $formID)) {
            return Command::FAILURE;
        }
        return Command::SUCCESS;
    }

    protected function importCSV($filename): array
    {
        $dataArray = [];
        if (($handle = fopen($filename, "r")) !== FALSE) {
            while ($data = fgetcsv($handle, escape: '\\')) {
                $dataArray[] = $data;
            }
            fclose($handle);
        }

        array_walk(
            $dataArray,
            function (&$a) use ($dataArray) {
                $a = array_combine($dataArray[0], $a);
            }
        );
        array_shift($dataArray);

        return $dataArray;
    }

    protected function importFromArray($csvMap, $formID): bool
    {
        $count = 0;
        $form = ElementForm::get()->byID($formID);
        if (! $form) {
            $this->output('Form not found');
            return false;
        }
        foreach ($csvMap as $row) {
            $id = (int) $row['ID'];
            $created = Convert::raw2sql($row['Created']);
            DB::query('INSERT INTO
                "SubmittedForm" ("ID", "ParentID", "ParentClass", "Created", "LastEdited")
                VALUES (' . $id . ', ' . (int) $formID . ', \'DNADesign\\\ElementalUserForms\\\Model\\\ElementForm\', \'' . $created . "', '" . $created . "')");
            foreach ($row as $key => $value) {
                if ($key === 'ID' || $key === 'Created') {
                    continue;
                }
                $field = $form->Fields()->filter('Title', $key)
                    ->exclude('ClassName', 'SilverStripe\UserForms\Model\EditableFormField\EditableFieldGroup')
                    ->first();
                if (! $field) {
                    $this->output('Field not found: ' . $key);
                    continue;
                }
                $this->output('Importing ' . $key . ' for submission ' . $id);
                $name = $field->Name;
                $class = $field->ClassName;
                $createFileObjects = false;
                if ($class === 'SilverStripe\UserForms\Model\EditableFormField\EditableFileField') {
                    $createFileObjects = true;
                    $class = 'SilverStripe\\\UserForms\\\Model\\\Submission\\\SubmittedFileField';
                    $this->output('Using custom class for file field: ' . $class);
                } else {
                    $class = 'SilverStripe\\\UserForms\\\Model\\\Submission\\\SubmittedFormField';
                }
                DB::query('INSERT INTO
                        "SubmittedFormField" ("ParentID", "Name", "Value", "Created", "LastEdited", "Title", "ClassName")
                        VALUES (' . $id . ", '" . Convert::raw2sql($name) . "', '" . Convert::raw2sql($value) . "', '" . $created . "', '" . $created . "', '" . Convert::raw2sql($key) . "', '" . $class . "')");
                $fieldID = DB::get_conn()->getGeneratedID('SubmittedFormField');
                if ($createFileObjects) {
                    if ($value) {
                        $this->makeFileObjects($value, $fieldID);
                    }
                }
            }
            $count++;
        }
        $this->output('Imported ' . $count . ' submissions');
        return true;
    }

    protected function makeFileObjects($fieldData, $formfieldID)
    {
        $this->output('Creating file objects for field data: ' . $fieldData);
        $sections = explode(' - ', $fieldData);

        if (count($sections) < 2) {
            $this->output('Unexpected file field data, skipping: ' . $fieldData);
            return;
        }

        $fileLink = explode('"', $sections[1])[1] ?? '';
        $linkNoQuery = explode('?', $fileLink)[0];

        $linkArray = explode('/', $linkNoQuery);
        $processedFileLocation = array_slice($linkArray, 4);

        foreach ($processedFileLocation as $segment) {
            if ($segment === '..' || $segment === '.' || str_contains($segment, "\0") || str_contains($segment, '\\')) {
                $this->output('Unsafe file path in CSV data, skipping: ' . $fileLink);
                return;
            }
        }

        $filename = basename(str_replace('\\', '/', $sections[0]));
        if ($filename === '' || $filename === '.' || $filename === '..') {
            $this->output('Unsafe file name in CSV data, skipping: ' . $sections[0]);
            return;
        }
        $filenameLocation = array_slice($processedFileLocation, 0);
        array_pop($filenameLocation); //protected hash
        $filenameLocation = implode('/', $filenameLocation);

        $fileFilename = $filenameLocation . '/' . $filename;

        $processedFileLocation = implode('/', $processedFileLocation);

        $protectedFolder = realpath(Director::publicFolder() . '/assets/.protected');
        $sourcePath = $protectedFolder ? realpath($protectedFolder . '/' . $processedFileLocation) : false;
        if ($sourcePath === false || ! str_starts_with($sourcePath, $protectedFolder . DIRECTORY_SEPARATOR) || ! is_file($sourcePath)) {
            $this->output('Source file not found in protected assets, skipping: ' . $processedFileLocation);
            return;
        }

        $file = File::create();
        $file->setFromString(file_get_contents($sourcePath), $fileFilename, null, null, [
            'visibility' => AssetStore::VISIBILITY_PROTECTED,
        ]);

        $file->ParentID = 0; // Change if needed

        $file->write();

        $fileID = $file->ID;

        // Now setup submittedfilefield object
        DB::query('INSERT INTO
            "SubmittedFileField" ("ID", "UploadedFileID")
            VALUES (' . (int) $formfieldID . ', ' . (int) $fileID . ')');
    }

    protected function makeRoom($csvMap)
    {
        // Check for any double up IDs
        // For our use case, we move the EXISTING ID to the next available ID, to make room for the CSV import
        $largestNewID = $this->getLargestNewID($csvMap);
        foreach ($csvMap as $row) {
            $id = $row['ID'];
            $existing = SubmittedForm::get()->filter('ID', $id)->first();
            if ($existing !== null) {
                $largestID = max($largestNewID, SubmittedForm::get()->max('ID'));
                $nextID = (int) $largestID + 1;
                $this->output('Moving existing ID ' . $id . ' to ' . $nextID);
                $this->moveExistingID($existing, $nextID);
            }
        }
    }

    protected function moveExistingID($existing, $newID)
    {
        $oldID = $existing->ID;
        $newID = (int) $newID;
        $oldID = (int) $oldID;
        DB::query('UPDATE "SubmittedForm" SET "ID" = ' . $newID . ' WHERE "ID" = ' . $oldID);
        DB::query('UPDATE "SubmittedFormField" SET "ParentID" = ' . $newID . ' WHERE "ParentID" = ' . $oldID);
    }

    protected function getLargestNewID($csvMap)
    {
        $largestNewID = 0;
        foreach ($csvMap as $row) {
            $this->output('Checking ID: ' . $row['ID']);
            $id = $row['ID'];
            if ($id > $largestNewID) {
                $largestNewID = $id;
            }
        }
        return $largestNewID;
    }

    protected function output($message): void
    {
        $this->polyOutput?->writeln('<info>' . OutputFormatter::escape((string) $message) . '</info>');
    }
}
