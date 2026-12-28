<?php

namespace App\Modules\Reports\Services;

use App\Core\Support\Sheet\SheetFormat;
use App\Core\Support\Sheet\SheetWriter;
use App\Modules\Reports\Services\Contracts\NoVisitExporterInterface;
use App\Modules\Reports\Services\Contracts\NoVisitServiceInterface;
use App\Modules\Reports\Support\ReportDefinition;
use App\Modules\Users\Models\User;
use Symfony\Component\HttpFoundation\Response;

/** Rows and columns are the screen's own, so the file cannot disagree with it. */
class NoVisitExporter implements NoVisitExporterInterface
{
    public function __construct(private readonly NoVisitServiceInterface $clients) {}

    public function download(User $viewer, array $filters, string $sort, SheetFormat $format): Response
    {
        $columns = ReportDefinition::find('30-days-no-visit')['columns'];

        return SheetWriter::download(
            '30-days-no-visit',
            $format,
            array_column($columns, 'label'),
            $this->cells($viewer, $filters, $sort, array_keys($columns)),
            // No figures here: a mobile must keep its leading zero.
            textColumns: array_keys(array_values($columns)),
        );
    }

    /**
     * A generator, so a long list is never held in memory whole.
     *
     * @param  array<string, string>  $filters
     * @param  list<string>  $keys
     * @return iterable<int, list<mixed>>
     */
    private function cells(User $viewer, array $filters, string $sort, array $keys): iterable
    {
        foreach ($this->clients->rows($viewer, $filters, $sort) as $row) {
            yield array_map(fn (string $key) => $row[$key], $keys);
        }
    }
}
