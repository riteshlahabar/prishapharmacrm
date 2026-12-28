<?php

namespace App\Modules\Calls\Providers;

use App\Core\Providers\ModuleServiceProvider;
use App\Modules\Calls\Models\CallLog;
use App\Modules\Calls\Policies\CallLogPolicy;
use App\Modules\Calls\Repositories\Contracts\CallCountRepositoryInterface;
use App\Modules\Calls\Repositories\Contracts\CallLogRepositoryInterface;
use App\Modules\Calls\Repositories\Contracts\CallSalesRepositoryInterface;
use App\Modules\Calls\Repositories\EloquentCallCountRepository;
use App\Modules\Calls\Repositories\EloquentCallLogRepository;
use App\Modules\Calls\Repositories\EloquentCallSalesRepository;
use App\Modules\Calls\Services\CallLogService;
use App\Modules\Calls\Services\CallSheetExporter;
use App\Modules\Calls\Services\Contracts\CallLogServiceInterface;
use App\Modules\Calls\Services\Contracts\CallSheetExporterInterface;

class CallsServiceProvider extends ModuleServiceProvider
{
    protected function name(): string
    {
        return 'Calls';
    }

    /**
     * Contract => implementation; see docs/modules/calls.md for status.
     */
    protected function bindings(): array
    {
        return [
            CallLogRepositoryInterface::class => EloquentCallLogRepository::class,
            CallSalesRepositoryInterface::class => EloquentCallSalesRepository::class,
            CallCountRepositoryInterface::class => EloquentCallCountRepository::class,
            CallLogServiceInterface::class => CallLogService::class,
            // Export only, and its own contract: the apps depend on the
            // service above to log a call and must not inherit a dependency
            // on file writing (docs/import-export.md).
            CallSheetExporterInterface::class => CallSheetExporter::class,
        ];
    }

    /** @return array<class-string, class-string> */
    protected function policies(): array
    {
        return [
            CallLog::class => CallLogPolicy::class,
        ];
    }
}
