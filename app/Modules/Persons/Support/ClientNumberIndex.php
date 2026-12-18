<?php

namespace App\Modules\Persons\Support;

use App\Modules\Persons\Models\Person;
use RuntimeException;

/**
 * Who is on record, by name and by number, held in memory for one import.
 *
 * Read once and kept up to date as rows are written, so a file of thousands
 * of rows costs a fixed number of lookups and a row is compared with the rows
 * above it exactly as it is with the clients already on record.
 */
final class ClientNumberIndex
{
    /** @var array<string, list<int>> name key => client ids */
    private array $idsByName = [];

    /** @var array<string, int> number key => client id */
    private array $idByNumber = [];

    /** @var array<int, string> client id => name, for the report */
    private array $names = [];

    /** @var array<int, int> client id => how many numbers it holds */
    private array $totals = [];

    /** @param  iterable<Person>  $clients */
    public function __construct(iterable $clients)
    {
        foreach ($clients as $client) {
            $this->remember($client);
        }
    }

    /** Trimmed, repeated spaces collapsed, case ignored, and nothing fuzzier. */
    public static function nameKey(string $name): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $name)));
    }

    /** Add a client, or take note of the numbers it has gained. */
    public function remember(Person $client): void
    {
        if (! isset($this->names[$client->id])) {
            $this->idsByName[self::nameKey($client->name)][] = $client->id;
            $this->names[$client->id] = $client->name;
        }

        $numbers = $client->allNumbers();
        $this->totals[$client->id] = count($numbers);

        foreach ($numbers as $number) {
            $this->idByNumber[MobileNumbers::key($number)] = $client->id;
        }
    }

    /** @return list<int> */
    public function idsNamed(string $name): array
    {
        return $this->idsByName[self::nameKey($name)] ?? [];
    }

    /**
     * The row's numbers nobody holds yet.
     *
     * @param  list<string>  $numbers
     * @return list<string>
     *
     * @throws RuntimeException when one is held by a client of another name
     */
    public function unclaimed(string $name, array $numbers): array
    {
        $named = $this->idsNamed($name);
        $free = [];

        foreach ($numbers as $number) {
            $owner = $this->ownerOf($number);

            if ($owner === null) {
                $free[] = $number;
            } elseif (! in_array($owner, $named, true)) {
                throw new RuntimeException(sprintf(
                    'The number %s already belongs to another client, "%s". Nothing from this row was saved.',
                    $number, $this->names[$owner],
                ));
            }
        }

        return $free;
    }

    /**
     * Which client of this name the row means. One is the answer; among
     * several, the one that already holds a number from the row.
     *
     * @param  list<string>  $numbers
     *
     * @throws RuntimeException when that does not single one out
     */
    public function clientFor(string $name, array $numbers): int
    {
        $named = $this->idsNamed($name);

        if (count($named) === 1) {
            return $named[0];
        }

        $holders = array_values(array_unique(array_filter(array_map($this->ownerOf(...), $numbers))));

        if (count($holders) !== 1) {
            throw new RuntimeException(sprintf(
                '%d clients are named "%s", so it is not clear which one this number belongs to. Nothing was added.',
                count($named), $name,
            ));
        }

        return $holders[0];
    }

    private function ownerOf(string $number): ?int
    {
        return $this->idByNumber[MobileNumbers::key($number)] ?? null;
    }

    public function totalOf(int $id): int
    {
        return $this->totals[$id] ?? 0;
    }
}
