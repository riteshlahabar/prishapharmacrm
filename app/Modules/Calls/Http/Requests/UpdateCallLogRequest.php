<?php

namespace App\Modules\Calls\Http\Requests;

use App\Core\Http\Requests\Concerns\BuildsProductLines;
use App\Modules\Calls\Enums\CallStatus;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Amending a call already logged: the outcome changed, the notes grew, or the
 * call-back moved. Every field is optional — the app sends only what changed.
 *
 * `person_id` is not amendable: a call was made to someone, and re-pointing it
 * would rewrite history. Logging it again against the right person is the
 * honest fix.
 */
class UpdateCallLogRequest extends FormRequest
{
    use BuildsProductLines;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['sometimes', 'required', Rule::in(CallStatus::values())],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'follow_up_at' => ['sometimes', 'nullable', 'date', 'after:now'],
            // Optional on every call: most are a conversation with nothing to
            // record. ProductService::priceLines is the second belt, for a
            // product deleted between the app loading its list and posting.
            ...$this->productLineRules(),
            // See `knowsCustomLines()`.
            'custom_lines' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'follow_up_at.after' => 'The follow-up date has to be in the future.',
            ...$this->productLineMessages(),
            'products.*.amount.max' => 'An amount cannot be more than ₹99,999,999.',
        ];
    }

    /** Only the keys actually sent, so a missing field is left alone. */
    public function payload(): array
    {
        $data = [];

        if ($this->has('status')) {
            $data['status'] = $this->string('status')->value();
        }

        if ($this->has('notes')) {
            $data['notes'] = $this->filled('notes') ? $this->string('notes')->trim()->value() : null;
        }

        if ($this->has('follow_up_at')) {
            $data['follow_up_at'] = $this->followUpAt();
        }

        // Absent means "leave the lines alone"; present and empty means
        // "the caller removed them all".
        if ($this->has('products')) {
            $data['products'] = $this->productLines();
            $data['keep_custom_lines'] = ! $this->knowsCustomLines();
        }

        return $data;
    }

    /**
     * Whether the app that sent these lines can show a custom one.
     *
     * An app from before custom items leaves such a line off its edit sheet,
     * so the list it posts back is short by a line the caller never saw. That
     * must not read as "she removed it". The app that does show them says so
     * with `custom_lines: true`, or by posting a custom row.
     */
    private function knowsCustomLines(): bool
    {
        return $this->boolean('custom_lines')
            || collect($this->productLines())->contains(fn (array $row) => $row['name'] !== '');
    }

    /**
     * The moved call-back, in the app timezone. Same reasoning as
     * `StoreCallLogRequest::followUpAt()`: the app sends an instant carrying
     * its offset, and Eloquent would store a `Z` value 5h30 out.
     */
    private function followUpAt(): ?Carbon
    {
        $value = $this->input('follow_up_at');

        return $value ? Carbon::parse($value)->setTimezone(config('app.timezone')) : null;
    }

    protected function prepareForValidation(): void
    {
        // A status that does not take a call-back makes the date moot; the
        // service clears it, so a date sent alongside is simply ignored.
        if ($this->input('status') !== null && $this->input('status') !== CallStatus::Callback->value) {
            $this->request->remove('follow_up_at');
        }
    }
}
