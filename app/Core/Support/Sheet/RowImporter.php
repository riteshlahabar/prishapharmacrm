<?php

namespace App\Core\Support\Sheet;

use Illuminate\Support\Facades\Validator;
use Throwable;

/**
 * The shape of every import — .csv, .xlsx or .xls alike: open the file, check
 * it carries the columns the module cannot work without, then for each row
 * normalise, validate and persist — collecting a message per failed row
 * instead of abandoning the file at the first bad one.
 *
 * A module subclass declares **what** a row is (columns, rules, how to save
 * one); this class owns the **how** (OCP — the loop, the line numbers, the
 * report). One bad row is reported with its line number and field message and
 * the rest still import, which is the only way a 500-row file from a client is
 * usable.
 *
 * Validation is Laravel's, with the real field messages, so an import rejects
 * a row for the same reason and in the same words the panel form would.
 */
abstract class RowImporter
{
    /** A guard, not a target: beyond this a file belongs in a queued job. */
    public const MAX_ROWS = 5000;

    /**
     * Every column the file may carry: `key => label`. The label is matched
     * as an alias, so the template's heading works as well as the raw key.
     *
     * @return array<string, string>
     */
    abstract public function columns(): array;

    /**
     * The column keys a file must carry to be worth reading at all — the
     * compulsory fields, starred in the template.
     *
     * @return array<int, string>
     */
    abstract public function requiredColumns(): array;

    /** @return array<string, array<int, mixed>|string> */
    abstract protected function rules(): array;

    /**
     * Save one validated row. Return ImportReport::CREATED, UPDATED or
     * SKIPPED; throw to report the row as failed with the exception message.
     *
     * @param  array<string, string|null>  $row
     */
    abstract protected function persist(array $row): string;

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [];
    }

    /**
     * Field names for the validator, so a message reads "The Mobile field is
     * required" with the column heading the admin sees in their file.
     *
     * @return array<string, string>
     */
    protected function attributes(): array
    {
        return $this->columns();
    }

    /**
     * Last chance to normalise a raw row before it is validated — lower-case
     * an email, map "Active" onto a boolean. Default: unchanged.
     *
     * @param  array<string, string|null>  $row
     * @return array<string, string|null>
     */
    protected function prepare(array $row): array
    {
        return $row;
    }

    /**
     * Import one uploaded file. The format is the extension the upload
     * actually had, settled by the request — never by what a filename
     * claims (ImportFileRequest).
     */
    public function import(string $path, SheetFormat $format): ImportReport
    {
        $report = new ImportReport;

        try {
            $reader = SheetReader::open($path, $format, $this->columns());
            $this->assertRequiredColumns($reader->found());
        } catch (SheetFormatException $e) {
            return $report->fatal($e->getMessage());
        }

        foreach ($reader->rows() as [$line, $raw]) {
            if ($report->handled() + $report->failedCount() >= self::MAX_ROWS) {
                $reader->close();

                return $report->fatal(SheetFormatException::tooManyRows(self::MAX_ROWS)->getMessage());
            }

            $this->importRow($report, $line, $raw);
        }

        return $report;
    }

    /** @param  array<string, string|null>  $raw */
    private function importRow(ImportReport $report, int $line, array $raw): void
    {
        $row = $this->prepare($raw);

        $validator = Validator::make($row, $this->rules(), $this->messages(), $this->attributes());

        if ($validator->fails()) {
            $report->failedRow($line, $validator->errors()->all());

            return;
        }

        try {
            $report->counted($this->persist($row));
        } catch (Throwable $e) {
            // A row that cannot be saved — an assignee who is not an MR, a
            // type retired between export and import — is this row's problem,
            // not the file's. Report it and carry on.
            $report->failedRow($line, [$e->getMessage()]);
        }
    }

    /** @param  array<int, string>  $found */
    private function assertRequiredColumns(array $found): void
    {
        $missing = array_diff($this->requiredColumns(), $found);

        if ($missing !== []) {
            throw SheetFormatException::missingColumns(
                array_map(fn (string $key) => $this->columns()[$key] ?? $key, $missing),
            );
        }
    }
}
