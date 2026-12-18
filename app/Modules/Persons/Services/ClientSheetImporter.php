<?php

namespace App\Modules\Persons\Services;

use App\Core\Support\Sheet\ImportReport;
use App\Core\Support\Sheet\RowImporter;
use App\Core\Support\Sheet\SheetFormat;
use App\Modules\ClientTypes\Services\Contracts\ClientTypeServiceInterface;
use App\Modules\Persons\Repositories\Contracts\PersonRepositoryInterface;
use App\Modules\Persons\Services\Contracts\ClientSheetImporterInterface;
use App\Modules\Persons\Services\Contracts\PersonMobileServiceInterface;
use App\Modules\Persons\Services\Contracts\PersonServiceInterface;
use App\Modules\Persons\Support\ClientNumberIndex;
use App\Modules\Persons\Support\ClientSheetColumns;
use App\Modules\Persons\Support\MobileNumbers;
use App\Modules\Users\Enums\UserRole;
use App\Modules\Users\Services\Contracts\UserServiceInterface;
use Illuminate\Database\QueryException;
use Illuminate\Validation\Rule;
use RuntimeException;

/**
 * Clients from a .csv, .xlsx or .xls file.
 *
 * **An import adds; it never overwrites.** The name decides which client a
 * row is about, the numbers decide what is new:
 *
 *  - an unknown name is a new client;
 *  - a known name with a new number gains that number and nothing else;
 *  - a known name with nothing new is a duplicate, and is skipped.
 *
 * Whatever those three leave open (a number that is somebody else's, a name
 * several clients share) is reported against the row and not written: a wrong
 * guess would put a number on the wrong client. `ClientNumberIndex` answers
 * the lookups and grows with every row, so a file is checked against itself
 * too, and importing it twice changes nothing the second time.
 *
 * Rules are the panel form's, so a row is refused for the same reason a typed
 * client would be. The loop, the line numbers and the report belong to
 * RowImporter.
 */
class ClientSheetImporter extends RowImporter implements ClientSheetImporterInterface
{
    /** What the Status column accepts, in either direction. */
    private const ACTIVE_WORDS = ['active', 'yes', 'y', '1', 'true'];

    private const INACTIVE_WORDS = ['inactive', 'no', 'n', '0', 'false'];

    private ClientNumberIndex $index;

    /** @var list<string> every type slug, read once per file */
    private array $types = [];

    /** @var array<string, int> "role|email" => user id, for this file */
    private array $assignees = [];

    private int $numbersAdded = 0;

    public function __construct(
        private readonly PersonServiceInterface $persons,
        private readonly PersonMobileServiceInterface $mobiles,
        // In-module: who is already on record is a question about
        // persistence, not a business rule.
        private readonly PersonRepositoryInterface $repository,
        private readonly ClientTypeServiceInterface $clientTypes,
        // Cross-module, through the contract: only the Users module may say
        // whether an address belongs to an active MR or telecaller.
        private readonly UserServiceInterface $users,
    ) {}

    public function import(string $path, SheetFormat $format): ImportReport
    {
        $this->index = new ClientNumberIndex($this->repository->streamNumbers());
        $this->types = $this->clientTypes->all()->pluck('slug')->all();
        $this->assignees = [];
        $this->numbersAdded = 0;

        $report = parent::import($path, $format);

        return $report->withStats([
            ['label' => 'Created', 'value' => $report->created(), 'colour' => 'success'],
            ['label' => 'Numbers added', 'value' => $this->numbersAdded, 'colour' => 'primary'],
            ['label' => 'Duplicates skipped', 'value' => $report->skipped(), 'colour' => 'secondary'],
            ['label' => 'Rows with problems', 'value' => $report->failedCount(), 'colour' => 'danger'],
        ]);
    }

    public function columns(): array
    {
        return ClientSheetColumns::importable();
    }

    public function requiredColumns(): array
    {
        return ClientSheetColumns::REQUIRED;
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            // The master decides what a client may be, exactly as on the form.
            'type' => ['required', 'string', Rule::in($this->types)],
            // The format only. Whose number it is, is what `persist` settles.
            ...array_fill_keys(ClientSheetColumns::MOBILES, MobileNumbers::FORMAT),
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'area' => ['nullable', 'string', 'max:150'],
            'landmark' => ['nullable', 'string', 'max:150'],
            'city' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'digits:6'],
            'specialization' => ['nullable', 'string', 'max:150'],
            'assigned_mr' => ['nullable', 'string', 'email', 'max:255'],
            'assigned_telecaller' => ['nullable', 'string', 'email', 'max:255'],
            'is_active' => ['nullable', 'string', Rule::in([...self::ACTIVE_WORDS, ...self::INACTIVE_WORDS])],
        ];
    }

    protected function messages(): array
    {
        return [
            ...array_fill_keys(
                array_map(fn (string $key) => "{$key}.regex", ClientSheetColumns::MOBILES),
                'The :attribute number may contain digits, spaces, + and - only.',
            ),
            'type.in' => 'There is no client type with that slug — check the Client Types master.',
            'pincode.digits' => 'The pincode must be exactly 6 digits.',
            'is_active.in' => 'The status must be "active" or "inactive".',
        ];
    }

    /**
     * Normalise before validating: the e-mail columns are lower-cased
     * because the lookup and the column both are, the type slug because
     * slugs are, and the status word so that "Active" is not an error.
     */
    protected function prepare(array $row): array
    {
        foreach (['email', 'assigned_mr', 'assigned_telecaller', 'is_active', 'type'] as $key) {
            if (($row[$key] ?? null) !== null) {
                $row[$key] = mb_strtolower(trim((string) $row[$key]));
            }
        }

        return $row;
    }

    /**
     * One row: a new client, new numbers for a known one, or a duplicate.
     *
     * @throws RuntimeException for a row the rules leave open, or an assignee
     *                          who is not an active account in that role
     */
    protected function persist(array $row): string
    {
        $numbers = $this->numbers($row);
        $new = $this->index->unclaimed($row['name'], $numbers);
        $isKnown = $this->index->idsNamed($row['name']) !== [];

        if ($isKnown && $new === []) {
            return ImportReport::SKIPPED;
        }

        try {
            if (! $isKnown) {
                $this->index->remember($this->persons->create($this->payload($row, $numbers)));

                return ImportReport::CREATED;
            }

            $this->addNumbers($this->index->clientFor($row['name'], $numbers), $new);

            return ImportReport::UPDATED;
        } catch (QueryException $e) {
            report($e);

            // Never the database's own words: they carry the SQL and its data.
            throw new RuntimeException('This row could not be saved. Nothing was changed; please try it again.');
        }
    }

    /** @param  list<string>  $new */
    private function addNumbers(int $clientId, array $new): void
    {
        $held = $this->index->totalOf($clientId);

        if ($held + count($new) > MobileNumbers::MAX_TOTAL) {
            throw new RuntimeException(sprintf(
                'This client already has %d number(s), and %d more would pass the limit of %d. None were added.',
                $held, count($new), MobileNumbers::MAX_TOTAL,
            ));
        }

        $this->index->remember($this->mobiles->add($clientId, $new));
        $this->numbersAdded += count($new);
    }

    /**
     * The row's numbers in column order, blanks dropped and a number typed
     * into two columns taken once.
     *
     * @param  array<string, string|null>  $row
     * @return list<string>
     */
    private function numbers(array $row): array
    {
        $numbers = [];

        foreach (ClientSheetColumns::MOBILES as $key) {
            if (($row[$key] ?? null) !== null) {
                $numbers[MobileNumbers::key($row[$key])] ??= $row[$key];
            }
        }

        return array_values($numbers);
    }

    /**
     * A new client as PersonService expects it.
     *
     * @param  array<string, string|null>  $row
     * @param  list<string>  $numbers
     * @return array<string, mixed>
     */
    private function payload(array $row, array $numbers): array
    {
        $text = ['email', 'address', 'area', 'landmark', 'city', 'state', 'pincode', 'specialization'];

        return [
            'name' => $row['name'],
            'type' => $row['type'],
            'mobile' => array_shift($numbers),
            ...($numbers === [] ? [] : ['other_mobiles' => $numbers]),
            // A file may leave any of these columns out altogether.
            ...array_map(fn (string $key) => $row[$key] ?? null, array_combine($text, $text)),
            'assigned_mr_id' => $this->assignee(UserRole::Mr, $row['assigned_mr'] ?? null),
            'assigned_telecaller_id' => $this->assignee(UserRole::Telecaller, $row['assigned_telecaller'] ?? null),
            // Absent means active: a file of new clients is a file of clients
            // to work, the same default as the form's checked box.
            'is_active' => ! in_array((string) ($row['is_active'] ?? 'active'), self::INACTIVE_WORDS, true),
        ];
    }

    /** An assignee's id from their address, or null when the cell is blank. */
    private function assignee(UserRole $role, ?string $email): ?int
    {
        if ($email === null || $email === '') {
            return null;
        }

        return $this->assignees["{$role->value}|{$email}"] ??= $this->findAssignee($role, $email);
    }

    private function findAssignee(UserRole $role, string $email): int
    {
        $user = $this->users->findActiveOfRoleByEmail($role, $email);

        if ($user === null) {
            $noun = $role === UserRole::Mr ? 'MR' : 'telecaller';

            throw new RuntimeException("No active {$noun} has the e-mail {$email}.");
        }

        return (int) $user->id;
    }
}
