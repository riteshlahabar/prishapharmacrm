<?php

namespace App\Modules\Reports\Providers;

use App\Core\Providers\ModuleServiceProvider;
use App\Modules\Reports\Services\Contracts\DailyActivityExporterInterface;
use App\Modules\Reports\Services\Contracts\DailyActivityServiceInterface;
use App\Modules\Reports\Services\Contracts\NoVisitExporterInterface;
use App\Modules\Reports\Services\Contracts\NoVisitServiceInterface;
use App\Modules\Reports\Services\Contracts\ReportServiceInterface;
use App\Modules\Reports\Services\DailyActivityExporter;
use App\Modules\Reports\Services\DailyActivityService;
use App\Modules\Reports\Services\NoVisitExporter;
use App\Modules\Reports\Services\NoVisitService;
use App\Modules\Reports\Services\ReportService;

/**
 * Reports owns **no table**. Every figure comes from another module's service
 * contract, so this module stays a composer of other people's numbers rather
 * than a second place where business rules live (docs/conventions.md).
 */
class ReportsServiceProvider extends ModuleServiceProvider
{
    protected function name(): string
    {
        return 'Reports';
    }

    protected function bindings(): array
    {
        return [
            ReportServiceInterface::class => ReportService::class,
            DailyActivityServiceInterface::class => DailyActivityService::class,
            DailyActivityExporterInterface::class => DailyActivityExporter::class,
            NoVisitServiceInterface::class => NoVisitService::class,
            NoVisitExporterInterface::class => NoVisitExporter::class,
        ];
    }
}
