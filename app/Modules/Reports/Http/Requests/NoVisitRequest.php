<?php

namespace App\Modules\Reports\Http\Requests;

use App\Core\Support\Sheet\SheetFormat;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The 30 Days No Visit report: the client list's search and two assignee
 * filters, a sort and a file format. All optional.
 */
class NoVisitRequest extends FormRequest
{
    /** Not the previous URL, which may be this bad one: see DailyActivityRequest. */
    protected $redirectRoute = 'reports.no-visit';

    /** The route's `permission:` middleware has already decided. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'assigned_mr_id' => ['bail', 'nullable', 'integer', 'min:1'],
            'assigned_telecaller_id' => ['bail', 'nullable', 'integer', 'min:1'],
            'sort' => ['nullable', 'string'],
            'format' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'search.*' => 'Search with up to 100 letters or numbers.',
            'assigned_mr_id.*' => 'Choose an MR from the list.',
            'assigned_telecaller_id.*' => 'Choose a telecaller from the list.',
        ];
    }

    /** @return array<string, string> only the filters that were filled in, by the client list's own keys */
    public function filters(): array
    {
        return array_filter([
            'search' => trim((string) $this->validated('search')),
            'assigned_mr_id' => (string) $this->validated('assigned_mr_id'),
            'assigned_telecaller_id' => (string) $this->validated('assigned_telecaller_id'),
        ], fn (string $value) => $value !== '');
    }

    public function sortKey(): string
    {
        return (string) $this->validated('sort');
    }

    public function sheetFormat(): SheetFormat
    {
        return SheetFormat::fromRequest($this->validated('format'));
    }
}
