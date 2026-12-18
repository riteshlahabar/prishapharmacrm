<?php

namespace App\Modules\Persons\Http\Resources;

use App\Modules\Persons\Models\Person;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The person shape both Flutter apps decode.
 *
 * `last_call` is filled by the telecaller's queue and left out everywhere
 * else. It arrives already rendered by the Calls module's own resource, so a
 * call looks the same here as it does on `/call-logs` — and this module never
 * reaches into `call_logs` itself (docs/conventions.md).
 *
 * @property Person $resource
 */
class PersonResource extends JsonResource
{
    /** @var array<string, mixed>|null */
    public ?array $lastCall = null;

    /** @param  array<string, mixed>|null  $call */
    public function withLastCall(?array $call): static
    {
        $this->lastCall = $call;

        return $this;
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $p = $this->resource;

        $data = [
            'id' => $p->id,
            'name' => $p->name,
            'type' => $p->type,
            'type_label' => $p->typeLabel(),
            'mobile' => $p->mobile,
            // Up to four more numbers, as plain strings. `mobile` stays the
            // primary, so a build that predates this key shows and dials
            // what it always did.
            'other_mobiles' => $p->otherNumbers(),
            'email' => $p->email,
            // The standard address, line by line, plus the joined form the
            // apps hand to a map. `address` stays the *first* line, which is
            // what both apps already read, so a build that predates the other
            // five keys still shows an address.
            'address' => $p->address,
            'area' => $p->area,
            'landmark' => $p->landmark,
            'city' => $p->city,
            'state' => $p->state,
            'pincode' => $p->pincode,
            'full_address' => $p->fullAddress(),
            'specialization' => $p->specialization,
            'is_active' => $p->is_active,
            // Region, retired. Both apps read it null-safely
            // (`(json['region'] as Map?)?['name']`), so dropping the key does
            // not break them. Un-comment to put it back:
            // 'region' => $this->whenLoaded('region', fn () => $p->region === null ? null : [
            //     'id' => $p->region->id,
            //     'name' => $p->region->name,
            //     'code' => $p->region->code,
            // ]),
            // Who the client is shared with. My Clients shows the *other*
            // side — a telecaller reads the MR here and vice versa — so each
            // app knows who to talk to about a client it did not add itself.
            'assigned_mr' => $this->whenLoaded('assignedMr', fn () => self::person($p->assignedMr)),
            'assigned_telecaller' => $this->whenLoaded(
                'assignedTelecaller',
                fn () => self::person($p->assignedTelecaller),
            ),
        ];

        if ($this->lastCall !== null) {
            $data['last_call'] = $this->lastCall;
        }

        return $data;
    }

    /**
     * An assignee as a picker-sized shape: enough to name and ring, nothing
     * more. Null when the column is empty — an admin may leave one side off
     * a client, even though a client added from an app always has both.
     *
     * @return array<string, mixed>|null
     */
    private static function person(mixed $user): ?array
    {
        return $user === null ? null : [
            'id' => $user->id,
            'name' => $user->name,
            'mobile' => $user->mobile,
        ];
    }
}
