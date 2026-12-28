<?php

namespace App\Modules\Reports\Services;

use App\Core\Support\Sheet\SheetFormat;
use App\Core\Support\Sheet\SheetWriter;
use App\Modules\Reports\Services\Contracts\DailyActivityExporterInterface;
use App\Modules\Reports\Services\Contracts\DailyActivityServiceInterface;
use App\Modules\Reports\Support\DailyActivitySheet;
use App\Modules\Users\Models\User;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rows come from the same service the screen reads, so the file carries the
 * same clamp and cannot hold a day the viewer could not open.
 */
class DailyActivityExporter implements DailyActivityExporterInterface
{
    public function __construct(private readonly DailyActivityServiceInterface $activity) {}

    public function people(User $viewer, string $date, string $sort, SheetFormat $format): Response
    {
        return $this->download(
            'daily-activity',
            DailyActivitySheet::people($this->activity->rows($viewer, $date, $sort)),
            $date,
            $format,
        );
    }

    public function day(User $viewer, int $userId, string $date, SheetFormat $format): Response
    {
        $day = $this->activity->day($viewer, $userId, $date);

        return $this->download(
            'daily-activity-'.Str::slug($day['person']->name),
            $day['person']->isMr()
                ? DailyActivitySheet::mrDay($day, $date)
                : DailyActivitySheet::telecallerDay($day, $date),
            $date,
            $format,
        );
    }

    /** @param  array{headings: list<string>, rows: list<list<mixed>>, text: list<int>}  $sheet */
    private function download(string $noun, array $sheet, string $date, SheetFormat $format): Response
    {
        return SheetWriter::download($noun, $format, $sheet['headings'], $sheet['rows'], $date, $date, $sheet['text']);
    }
}
