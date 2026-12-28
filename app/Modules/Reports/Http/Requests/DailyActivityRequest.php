<?php

namespace App\Modules\Reports\Http\Requests;

use App\Core\Support\Sheet\SheetFormat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

/**
 * Whose day, and which day. Both optional: no person means everyone, no date
 * means today in the application's timezone (Asia/Kolkata).
 *
 * Whether the person exists and is the viewer's to see is not asked here —
 * that is DailyActivityService's 404 (docs/authorization.md).
 */
class DailyActivityRequest extends FormRequest
{
    /**
     * Back to the clean report, not to the previous URL: on a GET the
     * previous URL may be this same bad one, which would redirect for ever.
     */
    protected $redirectRoute = 'reports.daily-activity';

    /** The route's `permission:` middleware has already decided. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'date' => ['bail', 'nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'user_id' => ['bail', 'nullable', 'integer', 'min:1'],
            'sort' => ['nullable', 'string'],
            'format' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'date.date_format' => 'Choose a valid date.',
            'date.before_or_equal' => 'The date cannot be in the future.',
            'user_id.*' => 'Choose an MR or telecaller from the list.',
        ];
    }

    public function day(): string
    {
        return $this->validated('date') ?? Carbon::today()->toDateString();
    }

    public function userId(): ?int
    {
        $id = $this->validated('user_id');

        return $id === null ? null : (int) $id;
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
