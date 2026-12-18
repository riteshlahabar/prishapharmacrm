<?php

namespace App\Modules\Persons\Support;

/**
 * The client file's columns, in one place: what an export writes, what an
 * import reads, and what the downloadable template offers.
 *
 * One list drives all three — the same reason ReportDefinition drives a
 * report's table and its CSV. A column that is on the export but not the
 * import is how a file stops round-tripping, and a file exported from the
 * panel, edited and imported straight back is the whole point.
 *
 * Labels are plain here and starred by `templateHeadings()`: the star marks a
 * compulsory field for whoever fills the template in, and SheetReader matches
 * a heading with or without it.
 */
final class ClientSheetColumns
{
    /**
     * Compulsory — a row without these cannot become a client. The mobile is
     * **not** among them: it is optional on the form, so a file may not carry
     * the column at all. A row is matched on its name, and its numbers are
     * what an import may add to a client on record (ClientSheetImporter).
     */
    public const REQUIRED = ['name', 'type'];

    /** The five number columns; the first is the primary. */
    public const MOBILES = ['mobile', 'mobile_2', 'mobile_3', 'mobile_4', 'mobile_5'];

    /**
     * The columns an import reads, `key => label`.
     *
     * Assignees are **e-mail addresses**: a name is not unique, and an admin
     * picking the wrong "Sharma" is a silent mis-assignment. The address is
     * also what the export writes, so the round trip needs no re-typing.
     *
     * @return array<string, string>
     */
    public static function importable(): array
    {
        return [
            'name' => 'Name',
            'type' => 'Type',
            'mobile' => 'Mobile',
            'mobile_2' => 'Mobile 2',
            'mobile_3' => 'Mobile 3',
            'mobile_4' => 'Mobile 4',
            'mobile_5' => 'Mobile 5',
            'email' => 'Email',
            // The standard address, in postal order (docs/client-address.md).
            'address' => 'Address',
            'area' => 'Area',
            'landmark' => 'Landmark',
            'city' => 'City',
            'state' => 'State',
            'pincode' => 'Pincode',
            'specialization' => 'Specialization',
            'assigned_mr' => 'Assigned MR (email)',
            'assigned_telecaller' => 'Assigned Telecaller (email)',
            'is_active' => 'Status (active/inactive)',
        ];
    }

    /**
     * The export's columns: everything importable, plus when the client was
     * added. The extra column is read-only — SheetReader ignores a heading it
     * does not know, so an exported file still imports.
     *
     * @return array<string, string>
     */
    public static function exportable(): array
    {
        return self::importable() + ['created_at' => 'Added On'];
    }

    /**
     * The template's heading row, compulsory columns starred.
     *
     * @return array<int, string>
     */
    public static function templateHeadings(): array
    {
        $headings = [];

        foreach (self::importable() as $key => $label) {
            $headings[] = in_array($key, self::REQUIRED, true) ? "{$label} *" : $label;
        }

        return $headings;
    }

    /**
     * Where the number columns sit, 0-based: Excel must keep them as text,
     * or a mobile turns into 9.8E+09. The template and the export share it,
     * since `exportable()` only adds a column at the end.
     *
     * @return list<int>
     */
    public static function textColumns(): array
    {
        return array_keys(array_intersect(array_keys(self::importable()), [...self::MOBILES, 'pincode']));
    }

    /**
     * Three filled-in rows, so the template shows the expected shape of a
     * type slug, a pincode and the status words, and how a client with one
     * number, three numbers and all five is written.
     *
     * The names and numbers are plainly made up: a template uploaded with its
     * examples still in it must not look like a real client.
     *
     * @param  string  $type  a slug that really exists in this deployment
     * @return array<int, array<int, string>>
     */
    public static function templateExamples(string $type): array
    {
        return [
            self::example($type, 'Dr. Sample One', 'sample.one@example.com', ['9000000001']),
            self::example($type, 'Dr. Sample Two', 'sample.two@example.com', ['9000000011', '9000000012', '9000000013']),
            self::example($type, 'Dr. Sample Three', 'sample.three@example.com', [
                '9000000021', '9000000022', '9000000023', '9000000024', '9000000025',
            ]),
        ];
    }

    /**
     * @param  list<string>  $mobiles
     * @return array<int, string>
     */
    private static function example(string $type, string $name, string $email, array $mobiles): array
    {
        return [
            $name, $type, ...array_pad($mobiles, count(self::MOBILES), ''), $email,
            '12 Sample Road', 'Sample Area', 'Opposite Sample Hospital', 'Nashik',
            'Maharashtra', '422005', 'Cardiology', '', '', 'active',
        ];
    }
}
