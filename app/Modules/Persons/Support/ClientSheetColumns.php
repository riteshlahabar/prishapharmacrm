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
     * the column at all. It is still the column a row is *matched* on, and a
     * row without one can only ever be a new client (ClientSheetImporter).
     */
    public const REQUIRED = ['name', 'type'];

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
     * One filled-in row, so the template shows the expected shape of a type
     * slug, a mobile, a pincode and the status words rather than describing
     * them in prose.
     *
     * @param  string  $type  a slug that really exists in this deployment
     * @return array<int, string>
     */
    public static function templateExample(string $type): array
    {
        return [
            'Dr. A. Sharma', $type, '9876543210', 'a.sharma@example.com',
            '12 Shivaji Road', 'Gangapur', 'Opposite City Hospital', 'Nashik',
            'Maharashtra', '422005', 'Cardiology', '', '', 'active',
        ];
    }
}
