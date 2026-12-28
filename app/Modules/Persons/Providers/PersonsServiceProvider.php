<?php

namespace App\Modules\Persons\Providers;

use App\Core\Providers\ModuleServiceProvider;
use App\Modules\Persons\Models\Person;
use App\Modules\Persons\Policies\PersonPolicy;
use App\Modules\Persons\Repositories\Contracts\PersonRepositoryInterface;
use App\Modules\Persons\Repositories\Contracts\PersonSyncRepositoryInterface;
use App\Modules\Persons\Repositories\EloquentPersonRepository;
use App\Modules\Persons\Repositories\EloquentPersonSyncRepository;
use App\Modules\Persons\Services\ClientSheetExporter;
use App\Modules\Persons\Services\ClientSheetImporter;
use App\Modules\Persons\Services\Contracts\ClientSheetExporterInterface;
use App\Modules\Persons\Services\Contracts\ClientSheetImporterInterface;
use App\Modules\Persons\Services\Contracts\PersonBulkAssignerInterface;
use App\Modules\Persons\Services\Contracts\PersonBulkDeleterInterface;
use App\Modules\Persons\Services\Contracts\PersonMobileServiceInterface;
use App\Modules\Persons\Services\Contracts\PersonServiceInterface;
use App\Modules\Persons\Services\Contracts\PersonSyncStateInterface;
use App\Modules\Persons\Services\PersonBulkAssigner;
use App\Modules\Persons\Services\PersonBulkDeleter;
use App\Modules\Persons\Services\PersonMobileService;
use App\Modules\Persons\Services\PersonService;
use App\Modules\Persons\Services\PersonSyncState;

class PersonsServiceProvider extends ModuleServiceProvider
{
    protected function name(): string
    {
        return 'Persons';
    }

    /**
     * Contract => implementation; see docs/modules/persons.md for status.
     */
    protected function bindings(): array
    {
        return [
            PersonRepositoryInterface::class => EloquentPersonRepository::class,
            PersonServiceInterface::class => PersonService::class,
            PersonMobileServiceInterface::class => PersonMobileService::class,
            PersonBulkDeleterInterface::class => PersonBulkDeleter::class,
            PersonBulkAssignerInterface::class => PersonBulkAssigner::class,
            PersonSyncRepositoryInterface::class => EloquentPersonSyncRepository::class,
            PersonSyncStateInterface::class => PersonSyncState::class,
            // Import and export are their own contracts, not more methods on
            // PersonService: the CRUD screens must not depend on how a file
            // is written (docs/import-export.md).
            ClientSheetExporterInterface::class => ClientSheetExporter::class,
            ClientSheetImporterInterface::class => ClientSheetImporter::class,
        ];
    }

    /** @return array<class-string, class-string> */
    protected function policies(): array
    {
        return [
            Person::class => PersonPolicy::class,
        ];
    }
}
