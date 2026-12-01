<?php

namespace App\Modules\Calls\Support;

use Illuminate\Http\Request;

/**
 * The call report's filter vocabulary, read from the request in one place.
 *
 * Both the report and its export read it from here. Restating the array in
 * the export controller would work until someone added a filter to one of
 * them — and an export that quietly ignores a filter the admin set is a file
 * they will trust and should not.
 */
final class CallFilters
{
    /** @return array<string, mixed> */
    public static function fromRequest(Request $request): array
    {
        return [
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
            'telecaller_id' => $request->input('telecaller_id'),
            // 'region_id' => $request->input('region_id'), // region retired
            'status' => $request->string('status')->value(),
            'search' => $request->string('search')->trim()->value(),
            'follow_up' => $request->boolean('follow_up'),
            'follow_up_due' => $request->boolean('follow_up_due'),
        ];
    }
}
