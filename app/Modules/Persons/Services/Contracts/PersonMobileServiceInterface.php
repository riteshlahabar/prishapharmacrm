<?php

namespace App\Modules\Persons\Services\Contracts;

use App\Modules\Persons\Models\Person;
use Illuminate\Validation\ValidationException;

/**
 * The rules for a client's numbers as a set: one primary on the client, at
 * most four extras beside it, none of them twice.
 */
interface PersonMobileServiceInterface
{
    /**
     * Settle `mobile` and `other_mobiles` against each other and against what
     * the client already holds. Extras with no primary promote the first one.
     * A key the data does not carry stays absent: it means "unchanged".
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws ValidationException naming the number at fault
     */
    public function settle(array $data, ?Person $current = null): array;

    /**
     * Write the settled `other_mobiles`, if the data carries them, and hand
     * the client back with its numbers loaded.
     *
     * @param  array<string, mixed>  $data
     */
    public function store(Person $person, array $data): Person;

    /**
     * Add numbers to a client and change nothing else: the first fills an
     * empty primary, the rest become extras. All of them or none.
     *
     * @param  list<string>  $mobiles
     *
     * @throws ValidationException when the client would pass five numbers
     */
    public function add(int $personId, array $mobiles): Person;
}
