<?php

namespace App\Modules\Visits\Console;

use App\Modules\Visits\Services\Contracts\VisitAddressResolverInterface;
use Illuminate\Console\Command;

/**
 * Fills in addresses for visits filed before this feature existed.
 *
 * New visits resolve themselves the moment they are saved, so this is a
 * one-off after deploy — and the tool to reach for if OpenStreetMap was
 * unreachable for a stretch.
 *
 * Slow on purpose: Nominatim's policy is one request a second, so 200 visits
 * take about three and a half minutes. Run it in batches rather than raising
 * the limit to five thousand; being banned helps nobody.
 */
class BackfillVisitAddressesCommand extends Command
{
    protected $signature = 'visits:backfill-addresses {--limit=50 : How many visits to look up in this run}';

    protected $description = 'Look up addresses for geotagged visits that have none (OpenStreetMap, ~1/second)';

    public function handle(VisitAddressResolverInterface $resolver): int
    {
        $limit = max(1, (int) $this->option('limit'));

        $this->info("Looking up up to {$limit} visit(s) — about ".ceil($limit * 1.1)." seconds.");

        $resolved = $resolver->resolvePending($limit);

        $this->info("Done. {$resolved} visit(s) now carry an address.");

        // Rows that came back empty are stamped, so a second run moves on to
        // the next batch rather than retrying the same unmapped points.
        if ($resolved < $limit) {
            $this->line('Run it again to continue, if any remain.');
        }

        return self::SUCCESS;
    }
}
