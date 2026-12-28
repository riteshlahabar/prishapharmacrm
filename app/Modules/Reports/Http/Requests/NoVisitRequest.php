<?php

namespace App\Modules\Reports\Http\Requests;

use App\Core\Support\Sheet\SheetFormat;
use Illuminate\Foundation\Http\FormRequest;

/** The 30 Days No Visit report takes no filter: only a sort and a file format. */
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
            'sort' => ['nullable', 'string'],
            'format' => ['nullable', 'string'],
        ];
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
