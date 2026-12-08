<?php

namespace App\Modules\Persons\Services;

use App\Core\Support\Sheet\ImportReport;
use App\Core\Support\Sheet\RowImporter;
use App\Modules\Persons\Repositories\Contracts\PersonRepositoryInterface;
use App\Modules\Persons\Services\Contracts\ClientSheetImporterInterface;
use App\Modules\Persons\Services\Contracts\PersonServiceInterface;
use App\Modules\Persons\Support\ClientSheetColumns;
use App\Modules\Users\Enums\UserRole;
use App\Modules\Users\Services\Contracts\UserServiceInterface;
use Illuminate\Validation\Rule;
use RuntimeException;

/**
 * Clients from a .csv, .xlsx or .xls file.
 *
 * **Mobile is the key, when the row carries one.** A row whose mobile is
 * already on record updates that client; anything else is a new one. Mobile is
 * the column the database makes unique, so an admin re-importing a corrected
 * file gets corrections rather than duplicates — the failure mode that makes
 * an import worse than typing.
 *
 * The number is **optional**, though, so a row may arrive without one, or the
 * column may be left out of the file altogether. Such a row has nothing to be
 * matched on and is therefore always *added*: importing the same mobile-less
 * file twice gives two clients. No second key is worth guessing at — a name is
 * not unique, and two doctors sharing one in a 500-row file is how an import
 * would start overwriting the wrong client.
 *
 * Rules are the panel form's rules (StorePersonRequest), so a row is refused
 * for the same reason and in the same words a typed client would be. Writing
 * goes through PersonService, so the specialization-by-type rule and the
 * column whitelist cannot be bypassed by arriving in a file.
 *
 * The loop, the line numbers and the report belong to RowImporter.
 */
class ClientSheetImporter extends RowImporter implements ClientSheetImporterInterface
{
    /** What the Status column accepts, in either direction. */
    private const ACTIVE_WORDS = ['active', 'yes', 'y', '1', 'true'];

    private const INACTIVE_WORDS = ['inactive', 'no', 'n', '0', 'false'];

    public function __construct(
        private readonly PersonServiceInterface $persons,
        // In-module: the upsert needs to know whether this mobile is on
        // record, which is a question about persistence, not a business rule.
        private readonly PersonRepositoryInterface $repository,
        // Cross-module, through the contract: only the Users module may say
        // whether an address belongs to an active MR or telecaller.
        private readonly UserServiceInterface $users,
    ) {}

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
            'type' => ['required', 'string', Rule::exists('client_types', 'slug')],
            // Optional, exactly as on the form. Uniqueness is not a rule here:
            // a number already on record is the upsert's signal, not an error.
            'mobile' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\- ]{7,20}$/'],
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
            'mobile.regex' => 'The mobile number may contain digits, spaces, + and - only.',
            'type.exists' => 'There is no client type with that slug — check the Client Types master.',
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
     * Upsert one client by mobile — or add it outright when the row carries no
     * mobile to be matched on.
     *
     * @throws RuntimeException when an assignee address is not an active
     *                          account in that role — reported against the
     *                          row, which is where the typo is.
     */
    protected function persist(array $row): string
    {
        $payload = $this->payload($row);

        // No number means no key, so the row cannot claim to be a client
        // already on record: it is a new one every time the file is imported.
        $existing = $payload['mobile'] === null
            ? null
            : $this->repository->findByMobile($payload['mobile']);

        if ($existing === null) {
            $this->persons->create($payload);

            return ImportReport::CREATED;
        }

        // Nothing to write is worth saying: an admin re-importing yesterday's
        // file wants to see that it changed nothing, not 400 "updated" rows.
        if (! $this->changes($existing->only(array_keys($payload)), $payload)) {
            return ImportReport::SKIPPED;
        }

        $this->persons->update($existing->id, $payload);

        return ImportReport::UPDATED;
    }

    /**
     * The row as PersonService expects it. A column the file does not carry
     * arrives as null, which is deliberate: a file *states* a client, so a
     * cleared cell clears the field rather than quietly keeping the old one.
     *
     * @param  array<string, string|null>  $row
     * @return array<string, mixed>
     */
    private function payload(array $row): array
    {
        return [
            'name' => $row['name'],
            'type' => $row['type'],
            // `?? null`, not a bare lookup: the column is optional now, so a
            // file may not carry it at all and SheetReader maps only the
            // columns it found.
            'mobile' => $row['mobile'] ?? null,
            'email' => $row['email'] ?? null,
            'address' => $row['address'] ?? null,
            'area' => $row['area'] ?? null,
            'landmark' => $row['landmark'] ?? null,
            'city' => $row['city'] ?? null,
            'state' => $row['state'] ?? null,
            'pincode' => $row['pincode'] ?? null,
            'specialization' => $row['specialization'] ?? null,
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

        $user = $this->users->findActiveOfRoleByEmail($role, $email);

        if ($user === null) {
            $noun = $role === UserRole::Mr ? 'MR' : 'telecaller';

            throw new RuntimeException("No active {$noun} has the e-mail {$email}.");
        }

        return (int) $user->id;
    }

    /**
     * Would this write change anything? Compared loosely on purpose: the row
     * is text and the model is typed, so `'1'` and `true` are the same
     * answer, and a strict comparison would report every row as updated.
     *
     * @param  array<string, mixed>  $current
     * @param  array<string, mixed>  $payload
     */
    private function changes(array $current, array $payload): bool
    {
        foreach ($payload as $key => $value) {
            $before = $current[$key] ?? null;

            if (is_bool($value)) {
                if ((bool) $before !== $value) {
                    return true;
                }

                continue;
            }

            if ((string) ($before ?? '') !== (string) ($value ?? '')) {
                return true;
            }
        }

        return false;
    }
}
