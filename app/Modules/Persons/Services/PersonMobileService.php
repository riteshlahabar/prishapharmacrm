<?php

namespace App\Modules\Persons\Services;

use App\Modules\Persons\Models\Person;
use App\Modules\Persons\Repositories\Contracts\PersonRepositoryInterface;
use App\Modules\Persons\Services\Contracts\PersonMobileServiceInterface;
use App\Modules\Persons\Support\MobileNumbers;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PersonMobileService implements PersonMobileServiceInterface
{
    private const REPEATED = 'This number is already saved for this client.';

    public function __construct(private readonly PersonRepositoryInterface $persons) {}

    public function settle(array $data, ?Person $current = null): array
    {
        $sendsPrimary = array_key_exists('mobile', $data);
        $sendsOthers = array_key_exists('other_mobiles', $data);

        if (! $sendsPrimary && ! $sendsOthers) {
            return $data;
        }

        $primary = $sendsPrimary ? $data['mobile'] : $current?->mobile;

        if (! $sendsOthers) {
            // An older app knows nothing of the extras, so they stay as they
            // are, and the primary it sends may not be one of them.
            $this->assertNotRepeated($primary, $current?->otherNumbers() ?? [], fn () => 'mobile');

            return $data;
        }

        $others = (array) ($data['other_mobiles'] ?? []);

        if ($primary === null && $others !== []) {
            $primary = array_shift($others);
            $data['mobile'] = $primary;
        }

        $this->assertNotRepeated($primary, $others, fn ($index) => "other_mobiles.{$index}");
        $this->assertWithinLimit(count($others) + ($primary === null ? 0 : 1));

        $data['other_mobiles'] = array_values($others);

        return $data;
    }

    public function store(Person $person, array $data): Person
    {
        if (array_key_exists('other_mobiles', $data)) {
            $this->persons->replaceOtherMobiles($person, $data['other_mobiles']);
        }

        return $person->load('otherMobiles');
    }

    public function add(int $personId, array $mobiles): Person
    {
        return DB::transaction(function () use ($personId, $mobiles) {
            $person = $this->persons->lockWithMobiles($personId);

            $settled = $this->settle([
                'mobile' => $person->mobile,
                'other_mobiles' => [...$person->otherNumbers(), ...$mobiles],
            ], $person);

            if ($settled['mobile'] !== $person->mobile) {
                $person->update(['mobile' => $settled['mobile']]);
            }

            return $this->store($person, $settled);
        });
    }

    /** @param  array<int|string, string>  $others */
    private function assertNotRepeated(?string $primary, array $others, callable $field): void
    {
        $repeated = MobileNumbers::repeated(['primary' => $primary] + $others);

        if ($repeated !== []) {
            throw ValidationException::withMessages([$field($repeated[0]) => self::REPEATED]);
        }
    }

    private function assertWithinLimit(int $total): void
    {
        if ($total > MobileNumbers::MAX_TOTAL) {
            throw ValidationException::withMessages([
                'other_mobiles' => 'A client can have at most '.MobileNumbers::MAX_TOTAL.' mobile numbers.',
            ]);
        }
    }
}
