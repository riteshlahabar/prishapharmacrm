<?php

namespace App\Modules\Reports\Support;

use App\Modules\Attendance\Models\Attendance;
use App\Modules\Calls\Models\CallLog;
use App\Modules\Messages\Models\Message;
use App\Modules\Visits\Models\Visit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The daily activity report as headings and rows, one line per thing done.
 *
 * Every figure is handed over as text: SpreadsheetFile leaves an integer 0
 * out of an Excel cell, and "no visits" must not look like "no data". A run
 * of digits still lands in Excel as a number, so the columns can be totalled.
 *
 * `text` lists the columns Excel must not turn into numbers.
 */
final class DailyActivitySheet
{
    private const MAP = 'https://www.google.com/maps/search/?api=1&query=';

    /** The columns of a person's day that land in Excel as numbers. */
    private const FIGURES = ['Amount', 'Total Visits', 'Total Calls'];

    /** @return array{headings: list<string>, rows: list<list<mixed>>, text: list<int>} */
    public static function people(array $rows): array
    {
        $columns = ReportDefinition::find('daily-activity')['columns'];

        return self::sheet(
            array_column($columns, 'label'),
            array_map(fn (array $row) => array_map(
                fn (string $key) => match (true) {
                    $row[$key] === null => null,
                    $columns[$key]['money'] ?? false => self::amount($row[$key]),
                    default => (string) $row[$key],
                },
                array_keys($columns),
            ), $rows),
            ['Name', 'Role'],
        );
    }

    /** Check-in, each visit, check-out. */
    public static function mrDay(array $day, string $date): array
    {
        $attendance = $day['attendance'];
        $who = [self::date($date), $day['person']->name];
        $rows = [];

        if ($attendance?->isCheckedIn()) {
            $rows[] = [...$who, 'Check in', self::time($attendance->check_in_at), null, null, null,
                ...self::punchPlace($attendance, 'check_in'), null, null, null, null, null];
        }

        foreach ($day['visits'] as $visit) {
            $rows[] = [...$who, 'Visit',
                $visit->in_time === null ? null : $visit->inTimeLabel(),
                $visit->out_time === null ? null : $visit->outTimeLabel(),
                $visit->person?->name,
                (string) $day['visits_to_date'][$visit->person_id],
                $visit->hasLocation() || $visit->hasAddress() ? $visit->locationLabel() : null,
                $visit->mapsUrl(),
                $visit->purposeLabel(),
                self::products($visit->products),
                self::lineAmount($visit->products),
                $visit->notes,
                self::photo($visit),
            ];
        }

        if ($attendance?->isCheckedOut()) {
            $rows[] = [...$who, "Check out (worked {$attendance->workedLabel()})", null,
                self::time($attendance->check_out_at), null, null,
                ...self::punchPlace($attendance, 'check_out'), null, null, null, null, null];
        }

        return self::sheet([
            'Date', 'MR', 'Activity', 'In Time', 'Out Time', 'Client', 'Total Visits', 'Place',
            'Map', 'Purpose', 'Products', 'Amount', 'Notes', 'Photo',
        ], $rows);
    }

    /** Each call, then each message sent to an MR. */
    public static function telecallerDay(array $day, string $date): array
    {
        $who = [self::date($date), $day['person']->name];

        $calls = $day['calls']->map(fn (CallLog $call) => [...$who, 'Call',
            self::time($call->called_at),
            $call->person?->name,
            (string) $day['calls_to_date'][$call->person_id],
            $call->person?->allNumbers()[0] ?? null,
            $call->statusLabel(),
            $call->follow_up_at?->format('d/m/Y g:i A'),
            self::products($call->products),
            self::lineAmount($call->products),
            $call->notes,
            null,
        ]);

        $messages = $day['messages']->map(fn (Message $message) => [...$who, 'Message',
            self::time($message->created_at),
            $message->person?->name,
            null, null, null, null, null, null,
            $message->subject.': '.$message->body,
            $message->recipient?->name,
        ]);

        return self::sheet([
            'Date', 'Telecaller', 'Activity', 'Time', 'Client', 'Total Calls', 'Number',
            'Status', 'Call Back On', 'Products', 'Amount', 'Notes', 'Sent To',
        ], [...$calls, ...$messages]);
    }

    /** @param  list<string>|null  $text  headings kept as text; all but the FIGURES when null */
    private static function sheet(array $headings, array $rows, ?array $text = null): array
    {
        $text ??= array_diff($headings, self::FIGURES);

        return [
            'headings' => $headings,
            'rows' => $rows,
            'text' => array_keys(array_intersect($headings, $text)),
        ];
    }

    /** @return array{?string, ?string} the coordinates and a map link to them */
    private static function punchPlace(Attendance $attendance, string $punch): array
    {
        $lat = $attendance->{"{$punch}_lat"};
        $lng = $attendance->{"{$punch}_lng"};

        return $lat === null || $lng === null
            ? [null, null]
            : ["{$lat}, {$lng}", self::MAP."{$lat},{$lng}"];
    }

    /** "Paracetamol × 2; Herbal tonic × 1 (custom)", or null when none. */
    private static function products(Collection $lines): ?string
    {
        return $lines->map(fn ($line) => "{$line->productName()} × {$line->box_qty}"
            .($line->product_id === null ? ' (custom)' : ''))->implode('; ') ?: null;
    }

    private static function lineAmount(Collection $lines): ?string
    {
        return $lines->isEmpty() ? null : self::amount($lines->sum(fn ($line) => $line->lineTotal()));
    }

    /** The scoped route, never the stored path (docs/visit-photos.md). */
    private static function photo(Visit $visit): ?string
    {
        return $visit->hasPhoto() ? route('visits.photo', $visit->id) : null;
    }

    private static function amount(float $amount): string
    {
        return number_format($amount, 2, '.', '');
    }

    private static function date(string $date): string
    {
        return Carbon::parse($date)->format('d/m/Y');
    }

    private static function time(?Carbon $at): ?string
    {
        return $at?->format('g:i A');
    }
}
