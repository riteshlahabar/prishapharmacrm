<?php

namespace App\Modules\Products\Services\Contracts;

/**
 * What Visits and Calls hand an app's product rows to, and get storable lines
 * back from — catalogue and custom rows alike (docs/visit-custom-lines.md).
 *
 * Separate from ProductServiceInterface (ISP): that one knows the catalogue,
 * this one knows what a line on a visit or a call looks like.
 */
interface ProductLineBuilderInterface
{
    /**
     * Catalogue lines first, then the custom ones in the order they came.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    public function build(array $rows): array;
}
