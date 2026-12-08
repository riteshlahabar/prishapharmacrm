<?php

namespace App\Modules\Persons\Http\Requests;

use App\Modules\Persons\Http\Requests\Concerns\BuildsAddress;
use App\Modules\Users\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Add Client, from either app. Separate from `StorePersonRequest` (the
 * panel's) because the apps may decide less: an admin fills the whole row,
 * an MR or telecaller fills the contact and names the counterpart.
 *
 * What the body may NOT carry:
 *  - the caller's own assignment — it comes from the token, like `mr_id` on
 *    a visit and `telecaller_id` on a call log;
 *  - `region_id` — retired; a device sending one still gets a 422
 *    rather than a silently ignored field;
 *  - `is_active` — a freshly added client is active.
 * Each is `prohibited` rather than ignored, so a client sending one gets a
 * 422 naming the field instead of silently having it dropped.
 *
 * The counterpart assignment is **optional**: a rep who does not know which
 * telecaller (or telecaller who does not know which rep) should own the
 * client leaves it unassigned, and an admin fills it in from the panel. Only
 * the caller's own side is certain from the moment the client exists.
 */
class StoreAppPersonRequest extends FormRequest
{
    use BuildsAddress;

    public function authorize(): bool
    {
        // The route's ability middleware has already settled which app this
        // is; PersonService settles what that app may write.
        return true;
    }

    /** Lower-case the email before `unique` sees it — see StorePersonRequest. */
    protected function prepareForValidation(): void
    {
        if ($this->has('email')) {
            $this->merge(['email' => $this->string('email')->trim()->lower()->value()]);
        }
    }

    public function rules(): array
    {
        $isMr = (bool) $this->user()?->isMr();

        return [
            'name' => ['required', 'string', 'max:255'],
            // Active types only: the panel's form may still offer a retired
            // type to a client already carrying it, but nothing new gets one.
            'type' => [
                'required', 'string',
                Rule::exists('client_types', 'slug')->where('is_active', true),
            ],
            // Optional, and unique when given: a rep adding a clinic they
            // walked past may not have the number yet, and the one number
            // they do have must not already be another client's.
            'mobile' => [
                'nullable', 'string', 'max:20', 'regex:/^[0-9+\- ]{7,20}$/',
                Rule::unique('persons', 'mobile'),
            ],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            // The standard address — the same six lines the panel writes, all
            // optional, so an older build of either app that only sends
            // `address` and `city` keeps working.
            ...$this->addressRules(),
            'specialization' => ['nullable', 'string', 'max:150'],

            // The counterpart: optional for the app that may name one, and
            // refused outright for the app whose own id it is. Optional, not
            // absent — an id that *is* sent still has to be an active user in
            // that role.
            'assigned_mr_id' => $isMr
                ? ['prohibited']
                : [
                    'nullable', 'integer',
                    Rule::exists('users', 'id')
                        ->where('role', UserRole::Mr->value)
                        ->where('is_active', true),
                ],
            'assigned_telecaller_id' => $isMr
                ? [
                    'nullable', 'integer',
                    Rule::exists('users', 'id')
                        ->where('role', UserRole::Telecaller->value)
                        ->where('is_active', true),
                ]
                : ['prohibited'],

            'region_id' => ['prohibited'],
            'is_active' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            ...$this->addressMessages(),
            'mobile.regex' => 'The mobile number may contain digits, spaces, + and - only.',
            'mobile.unique' => 'A client with this mobile number already exists.',
            'type.exists' => 'Choose a client type from the list.',
            'assigned_mr_id.exists' => 'The selected user is not an active MR.',
            'assigned_mr_id.prohibited' => 'You are the MR on a client you add.',
            'assigned_telecaller_id.exists' => 'The selected telecaller is not an active telecaller.',
            'assigned_telecaller_id.prohibited' => 'You are the telecaller on a client you add.',
            'region_id.prohibited' => 'Region is no longer used.',
            'is_active.prohibited' => 'A new client is always active.',
        ];
    }

    /**
     * The fields the body is allowed to decide. The caller's own assignment,
     * and `is_active` are added by `PersonService::createForApp`.
     *
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return [
            'name' => $this->string('name')->trim()->value(),
            'type' => $this->string('type')->value(),
            // NULL, not '', when the rep left it empty — see the unique
            // index in the mobile-optional migration.
            'mobile' => $this->filled('mobile') ? $this->string('mobile')->trim()->value() : null,
            'email' => $this->filled('email') ? $this->string('email')->trim()->lower()->value() : null,
            ...$this->addressPayload(),
            'specialization' => $this->filled('specialization')
                ? $this->string('specialization')->trim()->value()
                : null,
            'assigned_mr_id' => $this->input('assigned_mr_id') ?: null,
            'assigned_telecaller_id' => $this->input('assigned_telecaller_id') ?: null,
        ];
    }
}
