<?php

namespace App\Modules\Persons\Repositories;

use App\Modules\Persons\Models\Person;
use App\Modules\Persons\Models\PersonMobile;
use App\Modules\Persons\Repositories\Contracts\PersonSyncRepositoryInterface;
use Illuminate\Support\Collection;

class EloquentPersonSyncRepository implements PersonSyncRepositoryInterface
{
    public function clientRows(string $assigneeColumn, int $userId): Collection
    {
        return Person::query()
            ->leftJoin('client_types as ct', 'ct.slug', '=', 'persons.type')
            ->leftJoin('users as mr', 'mr.id', '=', 'persons.assigned_mr_id')
            ->leftJoin('users as tc', 'tc.id', '=', 'persons.assigned_telecaller_id')
            ->where("persons.{$assigneeColumn}", $userId)
            ->where('persons.is_active', true)
            ->orderBy('persons.id')
            ->select([
                'persons.*',
                'ct.label as type_label',
                'mr.name as mr_name',
                'mr.mobile as mr_mobile',
                'tc.name as telecaller_name',
                'tc.mobile as telecaller_mobile',
            ])
            ->toBase()
            ->get();
    }

    public function extraNumbers(string $assigneeColumn, int $userId): Collection
    {
        return PersonMobile::query()
            ->join('persons', 'persons.id', '=', 'person_mobiles.person_id')
            ->where("persons.{$assigneeColumn}", $userId)
            ->where('persons.is_active', true)
            ->orderBy('person_mobiles.id')
            ->select(['person_mobiles.person_id', 'person_mobiles.mobile'])
            ->toBase()
            ->get();
    }
}
