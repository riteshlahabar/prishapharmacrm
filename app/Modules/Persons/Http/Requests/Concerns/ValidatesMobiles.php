<?php

namespace App\Modules\Persons\Http\Requests\Concerns;

use App\Modules\Persons\Support\MobileNumbers;
use Closure;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * The primary `mobile` and the extra `other_mobiles`, for the panel's form
 * and both app requests.
 *
 * Every number is held to the same two rules: the format, and one number to
 * one client. The second looks at both columns a number can live in, so it
 * cannot be somebody's primary and somebody else's extra.
 *
 * `other_mobiles` left out of the body means "unchanged", which is what an
 * app build that predates the field sends. Sent null or empty it clears.
 */
trait ValidatesMobiles
{
    /** @return array<string, array<int, mixed>> */
    protected function mobileRules(mixed $personId = null, bool $partial = false): array
    {
        $number = [
            ...MobileNumbers::FORMAT,
            Rule::unique('persons', 'mobile')->ignore($personId),
            Rule::unique('person_mobiles', 'mobile')->ignore($personId, 'person_id'),
        ];

        return [
            'mobile' => $partial ? ['sometimes', ...$number] : $number,
            'other_mobiles' => ['sometimes', 'nullable', 'array', 'max:'.MobileNumbers::MAX_OTHERS],
            'other_mobiles.*' => $number,
        ];
    }

    /** @return array<string, string> */
    protected function mobileMessages(): array
    {
        return [
            'mobile.regex' => 'The mobile number may contain digits, spaces, + and - only.',
            'mobile.unique' => 'A client with this mobile number already exists.',
            'other_mobiles.array' => 'The other mobile numbers must be a list.',
            'other_mobiles.max' => 'A client can have at most '.MobileNumbers::MAX_TOTAL.' mobile numbers.',
            'other_mobiles.*.string' => 'The mobile number must be text.',
            'other_mobiles.*.max' => 'The mobile number may not be longer than 20 characters.',
            'other_mobiles.*.regex' => 'The mobile number may contain digits, spaces, + and - only.',
            'other_mobiles.*.unique' => 'A client with this mobile number already exists.',
        ];
    }

    /**
     * The same number twice in one body, reported on the later of the two.
     * Against a stored number the body did not send, PersonMobileService
     * checks, once it is settled that the caller may edit this client.
     *
     * @return array<int, Closure>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $others = $this->input('other_mobiles');

            if (! is_array($others)) {
                return;
            }

            foreach (MobileNumbers::repeated(['primary' => $this->input('mobile')] + $others) as $index) {
                $validator->errors()->add("other_mobiles.{$index}", 'This number is already entered for this client.');
            }
        }];
    }

    /**
     * Blank boxes dropped. The key itself is absent when the body left it
     * out, so "unchanged" survives as far as the service.
     *
     * @return array{other_mobiles?: array<int|string, string>}
     */
    protected function otherMobilesPayload(): array
    {
        if (! $this->has('other_mobiles')) {
            return [];
        }

        $numbers = array_map(
            fn ($mobile) => trim((string) $mobile),
            (array) ($this->input('other_mobiles') ?? []),
        );

        return ['other_mobiles' => array_filter($numbers, fn (string $mobile) => $mobile !== '')];
    }
}
