<?php

namespace App\Modules\Persons\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The ticked rows of the client list, for Delete Selected.
 *
 * Authorization is the route's `permission:persons.delete`, the same gate as
 * the single delete. The cap keeps one request bounded: the list never shows
 * more than a page of rows to tick.
 */
class BulkDestroyPersonRequest extends FormRequest
{
    public const MAX_IDS = 500;

    public function authorize(): bool
    {
        return $this->user()?->can('persons.delete') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:'.self::MAX_IDS],
            'ids.*' => ['required', 'integer', 'distinct'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'ids.required' => 'Tick at least one client to delete.',
            'ids.min' => 'Tick at least one client to delete.',
            'ids.max' => 'Delete at most '.self::MAX_IDS.' clients at a time.',
            'ids.*.integer' => 'One of the selected clients is not valid.',
            'ids.*.distinct' => 'A client was selected twice.',
        ];
    }

    /** @return list<int> */
    public function ids(): array
    {
        return array_map(intval(...), $this->validated('ids'));
    }
}
