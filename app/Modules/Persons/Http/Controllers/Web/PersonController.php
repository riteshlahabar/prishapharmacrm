<?php

namespace App\Modules\Persons\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\ClientTypes\Services\Contracts\ClientTypeServiceInterface;
use App\Modules\Persons\Http\Requests\BulkAssignPersonRequest;
use App\Modules\Persons\Http\Requests\BulkDestroyPersonRequest;
use App\Modules\Persons\Http\Requests\StorePersonRequest;
use App\Modules\Persons\Services\Contracts\PersonBulkAssignerInterface;
use App\Modules\Persons\Services\Contracts\PersonBulkDeleterInterface;
use App\Modules\Persons\Services\Contracts\PersonServiceInterface;
use App\Modules\Persons\Support\IndianStates;
use App\Modules\Regions\Services\Contracts\RegionServiceInterface;
use App\Modules\Users\Enums\UserRole;
use App\Modules\Users\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Admin CRUD for the contact book — "clients" in the panel, persons in the
 * code (docs/modules/persons.md).
 *
 * The list goes through paginateForUser, so a telecaller with panel access
 * sees every client: region, which used to clamp this, is retired and the
 * list is unscoped in the service rather than assembled here.
 */
class PersonController extends Controller
{
    /** Rows-per-page sizes on the list; the first is the default. */
    private const PER_PAGE_OPTIONS = [20, 50, 100, 200, 500];

    public function __construct(
        private readonly PersonServiceInterface $persons,
        private readonly RegionServiceInterface $regions,
        private readonly UserRepositoryInterface $users,
        private readonly ClientTypeServiceInterface $types,
    ) {}

    public function index(Request $request): View
    {
        $filters = [
            'search' => $request->string('search')->trim()->value(),
            'type' => $request->string('type')->value(),
            'pincode' => $request->string('pincode')->trim()->value(),
            // 'region_id' => $request->input('region_id'), // region retired
            'assigned_mr_id' => $request->input('assigned_mr_id'),
            'assigned_telecaller_id' => $request->input('assigned_telecaller_id'),
            'status' => $request->string('status')->value(),
            'unassigned' => $request->boolean('unassigned'),
        ];

        return view('persons::index', [
            'clients' => $this->persons->paginateForUser($request->user(), $filters, $this->perPage($request)),
            'filters' => $filters,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
        ] + $this->pickers());
    }

    /**
     * Only a size from the list: anything else (a typo, `per_page=100000`)
     * falls back to the default rather than letting one request pull the
     * whole client book.
     */
    private function perPage(Request $request): int
    {
        $size = $request->integer('per_page', self::PER_PAGE_OPTIONS[0]);

        return in_array($size, self::PER_PAGE_OPTIONS, true) ? $size : self::PER_PAGE_OPTIONS[0];
    }

    public function create(): View
    {
        return view('persons::form', ['person' => null] + $this->pickers(''));
    }

    public function store(StorePersonRequest $request): RedirectResponse
    {
        $person = $this->persons->create($request->payload());

        return redirect()->route('clients.index')
            ->with('success', "Client {$person->name} added.");
    }

    public function show(Request $request, int|string $person): View
    {
        return view('persons::show', [
            'person' => $this->persons->findForUser($request->user(), $person),
        ]);
    }

    public function edit(Request $request, int|string $person): View
    {
        $model = $this->persons->findForUser($request->user(), $person);

        return view('persons::form', ['person' => $model] + $this->pickers($model->type));
    }

    public function update(StorePersonRequest $request, int|string $person): RedirectResponse
    {
        $updated = $this->persons->update($person, $request->payload());

        return redirect()->route('clients.index')
            ->with('success', "Client {$updated->name} updated.");
    }

    public function destroy(int|string $person): RedirectResponse
    {
        $this->persons->delete($person);

        return redirect()->route('clients.index')->with('success', 'Client deleted.');
    }

    /**
     * Delete Selected. Clients with visits or call logs are kept, as with a
     * single delete, and named in a warning rather than failing the batch.
     */
    public function bulkDestroy(BulkDestroyPersonRequest $request, PersonBulkDeleterInterface $deleter): RedirectResponse
    {
        ['deleted' => $deleted, 'kept' => $kept] = $deleter->delete($request->ids());

        // Back to the same filters and page the admin was looking at.
        $redirect = redirect()->to(url()->previous(route('clients.index')));

        if ($deleted > 0) {
            $redirect->with('success', "{$deleted} client(s) deleted.");
        }

        if ($kept !== []) {
            $redirect->with('error', count($kept).' client(s) not deleted because they have visits or call logs: '
                .implode(', ', array_slice($kept, 0, 10)).(count($kept) > 10 ? ', …' : '').'.');
        }

        return $redirect;
    }

    /** Assign: the ticked clients go to the chosen MR, telecaller or both. */
    public function bulkAssign(BulkAssignPersonRequest $request, PersonBulkAssignerInterface $assigner): RedirectResponse
    {
        $assigned = $assigner->assign($request->ids(), $request->mrId(), $request->telecallerId());

        // Back to the same filters and page the admin was looking at.
        return redirect()->to(url()->previous(route('clients.index')))
            ->with('success', $assigned.' '.Str::plural('client', $assigned).' assigned.');
    }

    public function toggle(int|string $person): RedirectResponse
    {
        $active = $this->persons->toggleActive($person);

        return redirect()->route('clients.index')
            ->with('success', $active ? 'Client activated.' : 'Client deactivated.');
    }

    /**
     * Dropdown data shared by the list filters and the form.
     *
     * The form is given `optionsFor` so that editing a client whose type was
     * since retired still shows that type, instead of silently re-typing them
     * on the next save.
     */
    private function pickers(?string $currentType = null): array
    {
        return [
            'types' => $currentType === null
                ? $this->types->activeOptions()
                : $this->types->optionsFor($currentType),
            'regionOptions' => collect(), // region retired — see the form view
            // The `state` suggestion list. A list, not a master: the column
            // is free text, because both apps have a plain text field
            // (Persons\Support\IndianStates).
            'stateOptions' => IndianStates::all(),
            'mrOptions' => $this->users->activeOfRole(UserRole::Mr),
            'telecallerOptions' => $this->users->activeOfRole(UserRole::Telecaller),
        ];
    }
}
