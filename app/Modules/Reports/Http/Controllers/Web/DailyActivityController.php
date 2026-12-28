<?php

namespace App\Modules\Reports\Http\Controllers\Web;

use App\Core\Http\PerPage;
use App\Http\Controllers\Controller;
use App\Modules\Reports\Http\Requests\DailyActivityRequest;
use App\Modules\Reports\Services\Contracts\DailyActivityExporterInterface;
use App\Modules\Reports\Services\Contracts\DailyActivityServiceInterface;
use App\Modules\Reports\Support\ReportDefinition;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * The daily activity report. With no `user_id` it is everyone's totals for
 * the day; with one it is that person's whole day. The download follows the
 * same two shapes from the same query string.
 */
class DailyActivityController extends Controller
{
    public function __construct(
        private readonly DailyActivityServiceInterface $activity,
        private readonly DailyActivityExporterInterface $exporter,
    ) {}

    public function show(DailyActivityRequest $request): View
    {
        $viewer = $request->user();
        $userId = $request->userId();

        $shared = [
            'definition' => ReportDefinition::find('daily-activity'),
            'date' => $request->day(),
            'people' => $this->activity->people($viewer),
            'userId' => $userId,
        ];

        if ($userId !== null) {
            return view('reports::daily.day', $shared + [
                'day' => $this->activity->day($viewer, $userId, $request->day()),
            ]);
        }

        return view('reports::daily.index', $shared + [
            'sort' => $request->sortKey(),
            'rows' => $this->activity->page(
                $viewer, $request->day(), $request->sortKey(), PerPage::DEFAULT,
            ),
        ]);
    }

    public function export(DailyActivityRequest $request): Response
    {
        $viewer = $request->user();
        $userId = $request->userId();

        return $userId === null
            ? $this->exporter->people($viewer, $request->day(), $request->sortKey(), $request->sheetFormat())
            : $this->exporter->day($viewer, $userId, $request->day(), $request->sheetFormat());
    }
}
