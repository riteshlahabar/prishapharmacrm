<?php

namespace App\Core\Support\Geo\Contracts;

/**
 * Turns a GPS reading into a human address.
 *
 * One method on purpose (ISP): every caller has the same question — "what is
 * standing here?" — and nothing else about the provider is any of their
 * business. Swapping OpenStreetMap for Google is a binding in
 * AppServiceProvider, not an edit anywhere a visit is saved.
 */
interface ReverseGeocoderInterface
{
    /**
     * The address at these coordinates, or null when it cannot be had —
     * the service is off, unreachable, rate-limited, or simply has nothing
     * mapped out there.
     *
     * Null, never an exception: an address is a convenience on top of the
     * coordinates, and a visit must never fail to save because a map server
     * was down.
     */
    public function lookup(float $latitude, float $longitude): ?string;
}
