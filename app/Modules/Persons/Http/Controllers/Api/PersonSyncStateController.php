<?php

namespace App\Modules\Persons\Http\Controllers\Api;

use App\Core\Http\ApiResponse;
use App\Http\Controllers\Controller;
use App\Modules\Persons\Services\Contracts\PersonSyncStateInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * `GET /api/v1/persons/sync-state` — has my client list changed?
 *
 * Both apps keep My Clients on the phone and ask this before fetching it
 * again. It takes no input: whose list it is comes from the token.
 */
class PersonSyncStateController extends Controller
{
    public function __construct(private readonly PersonSyncStateInterface $state) {}

    public function __invoke(Request $request): JsonResponse
    {
        return ApiResponse::success(['version' => $this->state->versionFor($request->user())]);
    }
}
