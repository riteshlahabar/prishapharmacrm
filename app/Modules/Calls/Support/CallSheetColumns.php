<?php

namespace App\Modules\Calls\Support;

/**
 * The call report's export columns, in one place.
 *
 * Export only — there is no import. Calls are logged by the telecaller app
 * from a real conversation, and a call nobody made is not a row an admin may
 * paste in (docs/modules/calls.md).
 *
 * The list is the screen's columns plus the three the table has no room for —
 * the client's mobile, the products discussed, and the full note rather than
 * the 40 characters the cell shows. Those are the reason an admin exports a
 * call report at all.
 */
final class CallSheetColumns
{
    /** @return array<string, string> */
    public static function all(): array
    {
        return [
            'called_at' => 'Called On',
            'telecaller' => 'Telecaller',
            'client' => 'Client',
            'client_mobile' => 'Client Mobile',
            'client_type' => 'Client Type',
            'client_city' => 'City',
            'status' => 'Outcome',
            'follow_up_at' => 'Call Back On',
            'follow_up_done_at' => 'Call Back Done',
            'products' => 'Products Discussed',
            'notes' => 'Notes',
        ];
    }

    /** @return array<int, string> */
    public static function headings(): array
    {
        return array_values(self::all());
    }

    /** @return array<int, string> */
    public static function keys(): array
    {
        return array_keys(self::all());
    }
}
