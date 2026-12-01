<?php

namespace App\Modules\Visits\Database\Factories;

use App\Modules\Persons\Models\Person;
use App\Modules\Users\Models\User;
use App\Modules\Visits\Enums\VisitPurpose;
use App\Modules\Visits\Models\Visit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Visit>
 */
class VisitFactory extends Factory
{
    protected $model = Visit::class;

    public function definition(): array
    {
        return [
            'mr_id' => User::factory()->mr(),
            'person_id' => Person::factory(),
            'visit_date' => now()->toDateString(),
            'purpose' => VisitPurpose::ProductDetailing,
            'in_time' => '10:30',
            'out_time' => '11:15',
            'latitude' => '19.0760000',
            'longitude' => '72.8777000',
            'location_fetched_at' => now(),
            'notes' => fake()->sentence(),
        ];
    }

    public function forMr(User|int $mr): static
    {
        return $this->state(['mr_id' => $mr instanceof User ? $mr->id : $mr]);
    }

    public function forPerson(Person|int $person): static
    {
        return $this->state(['person_id' => $person instanceof Person ? $person->id : $person]);
    }

    public function onDate(string $date): static
    {
        return $this->state(['visit_date' => $date]);
    }

    public function daysAgo(int $days): static
    {
        return $this->state(['visit_date' => now()->subDays($days)->toDateString()]);
    }

    public function purpose(VisitPurpose $purpose): static
    {
        return $this->state(['purpose' => $purpose]);
    }

    /** An entry filed without a GPS fix. */
    public function withoutGeo(): static
    {
        return $this->state([
            'latitude' => null,
            'longitude' => null,
            'location_fetched_at' => null,
        ]);
    }

    /**
     * A visit carrying a shopfront photo. The path is all the row holds, so a
     * test that only needs `hasPhoto()` costs no file; one that fetches the
     * bytes puts them on the fake disk itself.
     */
    public function withPhoto(string $path = 'visit-photos/2026/11/shopfront.jpg'): static
    {
        return $this->state([
            'photo_path' => $path,
            'photo_taken_at' => now(),
        ]);
    }

    /** In-time only, so `durationMinutes()` stays null. */
    public function unfinished(): static
    {
        return $this->state(['out_time' => null]);
    }

    /** A visit whose address has already been resolved from its coordinates. */
    public function withAddress(string $address = 'MG Road, Andheri West, Mumbai, Maharashtra, 400058'): static
    {
        return $this->state([
            'location_address' => $address,
            'location_address_fetched_at' => now(),
        ]);
    }

    /**
     * Asked about, and OpenStreetMap had nothing: the stamp without the
     * address. `needsAddressLookup()` must read false on this.
     */
    public function addressNotFound(): static
    {
        return $this->state([
            'location_address' => null,
            'location_address_fetched_at' => now(),
        ]);
    }
}
