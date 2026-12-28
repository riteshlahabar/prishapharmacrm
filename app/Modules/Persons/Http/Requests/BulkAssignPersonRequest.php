<?php

namespace App\Modules\Persons\Http\Requests;

use App\Modules\Users\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * The ticked rows of the client list and who they go to, for Assign.
 *
 * Authorization is the route's `permission:persons.update`, the same gate as
 * assigning on one client's edit form. A blank assignee means "do not change".
 */
class BulkAssignPersonRequest extends FormRequest
{
    /** Its own bag: the errors show in the modal, not in the page's alert. */
    public const ERROR_BAG = 'bulkAssign';

    public const MAX_IDS = 500;

    protected $errorBag = self::ERROR_BAG;

    public function authorize(): bool
    {
        return $this->user()?->can('persons.update') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:'.self::MAX_IDS],
            'ids.*' => ['required', 'integer', 'distinct'],
            'assigned_mr_id' => [
                'bail', 'nullable', 'required_without:assigned_telecaller_id', 'integer',
                $this->activeUserOf(UserRole::Mr),
            ],
            'assigned_telecaller_id' => [
                'bail', 'nullable', 'integer',
                $this->activeUserOf(UserRole::Telecaller),
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'ids.required' => 'Tick at least one client to assign.',
            'ids.min' => 'Tick at least one client to assign.',
            'ids.max' => 'Assign at most '.self::MAX_IDS.' clients at a time.',
            'ids.*.integer' => 'One of the selected clients is not valid.',
            'ids.*.distinct' => 'A client was selected twice.',
            'assigned_mr_id.required_without' => 'Choose an MR or a telecaller.',
            'assigned_mr_id.integer' => 'The selected user is not an active MR.',
            'assigned_mr_id.exists' => 'The selected user is not an active MR.',
            'assigned_telecaller_id.integer' => 'The selected telecaller is not an active telecaller.',
            'assigned_telecaller_id.exists' => 'The selected telecaller is not an active telecaller.',
        ];
    }

    /** @return list<int> */
    public function ids(): array
    {
        return array_values(array_map(intval(...), $this->validated('ids')));
    }

    /** The chosen MR, or null to leave each client's MR alone. */
    public function mrId(): ?int
    {
        return $this->chosen('assigned_mr_id');
    }

    /** The chosen telecaller, or null to leave each client's telecaller alone. */
    public function telecallerId(): ?int
    {
        return $this->chosen('assigned_telecaller_id');
    }

    private function chosen(string $field): ?int
    {
        $id = $this->validated($field);

        return $id === null ? null : (int) $id;
    }

    private function activeUserOf(UserRole $role): Exists
    {
        return Rule::exists('users', 'id')
            ->where('role', $role->value)
            ->where('is_active', true);
    }
}
