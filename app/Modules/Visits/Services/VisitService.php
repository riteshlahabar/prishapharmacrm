<?php

namespace App\Modules\Visits\Services;

use App\Modules\Products\Services\Contracts\ProductLineBuilderInterface;
use App\Modules\Regions\Services\Contracts\RegionAssignmentServiceInterface;
use App\Modules\Users\Models\User;
use App\Modules\Visits\Enums\VisitPurpose;
use App\Modules\Visits\Jobs\ResolveVisitAddress;
use App\Modules\Visits\Models\Visit;
use App\Modules\Visits\Repositories\Contracts\VisitRepositoryInterface;
use App\Modules\Visits\Services\Contracts\VisitPhotoStoreInterface;
use App\Modules\Visits\Services\Contracts\VisitServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class VisitService implements VisitServiceInterface
{
    public function __construct(
        private readonly VisitRepositoryInterface $visits,
        private readonly RegionAssignmentServiceInterface $assignment,
        // Posted rows → storable lines. A catalogue line is priced by the
        // Products module through its contract; a custom one carries the
        // amount the rep typed (docs/conventions.md).
        private readonly ProductLineBuilderInterface $lines,
        // Where the shopfront photo goes. The service knows a visit may carry
        // one; only this knows which disk and folder.
        private readonly VisitPhotoStoreInterface $photos,
    ) {}

    /**
     * The MR comes from the authenticated caller, never from the request body:
     * an app build with a tampered payload must not be able to file a visit
     * against somebody else's name.
     */
    public function createFor(User $mr, array $data): Visit
    {
        // Written before the row so the insert carries its path: a visit is
        // never saved pointing at a file that failed to land.
        $photoPath = ($data['photo'] ?? null) instanceof UploadedFile
            ? $this->photos->put($data['photo'])
            : null;

        /** @var Visit $visit */
        $visit = $this->visits->create([
            'mr_id' => $mr->id,
            'person_id' => $data['person_id'],
            'visit_date' => $data['visit_date'] ?? now()->toDateString(),
            'purpose' => $data['purpose'] instanceof VisitPurpose
                ? $data['purpose']
                : VisitPurpose::from((string) $data['purpose']),
            'in_time' => $data['in_time'] ?? null,
            'out_time' => $data['out_time'] ?? null,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            // When the device read the GPS. Absent if it sent coordinates
            // without saying when, or sent none at all.
            'location_fetched_at' => isset($data['latitude'], $data['longitude'])
                ? ($data['location_fetched_at'] ?? now())
                : null,
            'photo_path' => $photoPath,
            // The device clock at the shutter, when the app said so. Absent
            // with no photo, so the column never dates a visit that has none.
            'photo_taken_at' => $photoPath === null
                ? null
                : ($data['photo_taken_at'] ?? now()),
            'notes' => $data['notes'] ?? null,
        ]);

        $this->syncProducts($visit, $data['products'] ?? []);

        // The address behind the coordinates, after the phone has been
        // answered. `afterResponse` and not a queued job on purpose — see
        // ResolveVisitAddress. The visit is already saved either way: an
        // address is a convenience, not part of the record.
        if ($visit->hasLocation()) {
            ResolveVisitAddress::dispatch($visit->id)->afterResponse();
        }

        return $visit->load('products.product');
    }

    /**
     * Amends a visit the rep filed themselves. Only the keys present in
     * [$data] are written, so a PATCH that moves the clocks alone leaves the
     * notes and the product lines as they were.
     *
     * The person, the coordinates and the photo are not touched here: those
     * are what the visit *is*, and what proves the rep was standing there.
     * See UpdateVisitRequest for the reasoning.
     */
    public function updateFor(User $mr, int|string $id, array $data): Visit
    {
        $visit = $this->amendableBy($mr, $id);

        $attributes = [];

        if (array_key_exists('purpose', $data)) {
            $attributes['purpose'] = $data['purpose'] instanceof VisitPurpose
                ? $data['purpose']
                : VisitPurpose::from((string) $data['purpose']);
        }

        foreach (['in_time', 'out_time', 'notes'] as $key) {
            if (array_key_exists($key, $data)) {
                $attributes[$key] = $data[$key];
            }
        }

        /** @var Visit $updated */
        $updated = $attributes === []
            ? $visit
            : $this->visits->update($visit->id, $attributes);

        // Only when the amendment mentions them: a PATCH that changes the
        // purpose alone must not wipe the lines the visit was filed with.
        if (array_key_exists('products', $data)) {
            $this->syncProducts($updated, $data['products'] ?? []);
        }

        return $updated->load(['person', 'products.product']);
    }

    /**
     * The rep's own visit, or a 404. Reported as missing rather than
     * forbidden for the same reason as `findForUser`: the app is told only
     * that there is nothing here for it to edit.
     */
    private function amendableBy(User $mr, int|string $id): Visit
    {
        $visit = $this->find($id);

        if (! Gate::forUser($mr)->allows('amend', $visit)) {
            throw new ModelNotFoundException;
        }

        return $visit;
    }

    /**
     * Replace the visit's product lines with what was posted. Called with an
     * empty list it clears them, which is what an app sends when the rep
     * removes every row.
     *
     * Catalogue lines and the rep's own one-off lines arrive mixed in the one
     * list; sorting them out is the line builder's job.
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function syncProducts(Visit $visit, array $rows): void
    {
        $visit->products()->delete();

        foreach ($this->lines->build($rows) as $line) {
            $visit->products()->create($line);
        }
    }

    public function find(int|string $id): Visit
    {
        /** @var Visit */
        return $this->visits->findOrFail($id);
    }

    /**
     * A visit a non-admin has no territory for is reported as missing, not as
     * forbidden: confirming the row exists would already leak that an MR
     * called on that person.
     */
    public function findForUser(User $user, int|string $id): Visit
    {
        $visit = $this->find($id);

        // The rule itself lives in VisitPolicy, so the panel and the API
        // cannot drift apart; what differs is only how a denial is reported.
        if (! Gate::forUser($user)->allows('view', $visit)) {
            throw new ModelNotFoundException;
        }

        return $visit;
    }

    /**
     * Drops the row and its photo together. The file goes second: a failed
     * delete would otherwise leave a visit pointing at bytes that are gone,
     * and an orphan file is the cheaper of the two mistakes.
     */
    public function delete(int|string $id): bool
    {
        $path = $this->visits->find($id)?->photo_path;

        $deleted = $this->visits->delete($id);

        if ($deleted) {
            $this->photos->delete($path);
        }

        return $deleted;
    }

    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->visits->paginateWithRelations($perPage, $filters);
    }

    public function paginateForUser(User $user, array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->paginate($this->clampToTerritory($user, $filters), $perPage);
    }

    public function historyFor(User $mr, array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->paginate(array_merge($filters, ['mr_id' => $mr->id]), $perPage);
    }

    public function summary(array $filters = []): array
    {
        return $this->visits->summary($filters);
    }

    /**
     * Visits per day for whatever this user may see. Only the clamped form is
     * exposed: a dashboard always renders for somebody, and an unclamped
     * trend is the kind of thing a caller forgets to scope.
     */
    public function trendForUser(User $user, array $filters = []): array
    {
        return $this->visits->trend($this->clampToTerritory($user, $filters));
    }

    /** Busiest reps first, within what this user may see. */
    public function countsByMrForUser(User $user, array $filters = [], int $limit = 10): array
    {
        return $this->visits->countsByMr($this->clampToTerritory($user, $filters), $limit);
    }

    /** Per-rep visit figures for the Reports module, clamped to this viewer. */
    public function perMrSummaryForUser(User $user, array $filters = []): array
    {
        return $this->visits->perMrSummary($this->clampToTerritory($user, $filters));
    }

    /** Sale per rep, clamped to this viewer. */
    public function salesByMrForUser(User $user, array $filters = []): array
    {
        return $this->visits->salesByMr($this->clampToTerritory($user, $filters));
    }

    /** Visits in the order they were made, clamped to this viewer. */
    public function inTimeOrderForUser(User $user, array $filters = []): Collection
    {
        return $this->visits->inTimeOrder($this->clampToTerritory($user, $filters));
    }

    public function countsByPersonForUser(User $user, array $personIds, array $filters = []): array
    {
        return $this->visits->countsByPerson($personIds, $this->clampToTerritory($user, $filters));
    }

    /** Visits per region, clamped to this viewer. */
    public function countsByRegionForUser(User $user, array $filters = []): array
    {
        return $this->visits->countsByRegion($this->clampToTerritory($user, $filters));
    }

    /**
     * Newest visit per person, keyed by `person_id`. The caller has already
     * had the person list clamped, so the ids coming in are in scope.
     */
    public function lastVisitsFor(array $personIds): Collection
    {
        return $this->visits->lastVisitPerPerson($personIds);
    }

    public function summaryForUser(User $user, array $filters = []): array
    {
        return $this->summary($this->clampToTerritory($user, $filters));
    }

    /**
     * No territory clamp any more: region is retired, so there is nothing to
     * pin a viewer to and visit figures are shared like the client master.
     * A rep's own visit list is still narrowed by `mr_id` elsewhere.
     *
     * Kept as a seam — un-comment the body to restore the region clamp.
     */
    private function clampToTerritory(User $user, array $filters): array
    {
        // if (! $user->isAdmin()) {
        //     $filters['region_scope'] = $this->assignment->idsFor($user);
        // }

        return $filters;
    }
}
