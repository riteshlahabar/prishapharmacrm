<?php

namespace App\Modules\Calls\Services;

use App\Core\Support\Sheet\SheetFormat;
use App\Core\Support\Sheet\SheetWriter;
use App\Modules\Calls\Models\CallLog;
use App\Modules\Calls\Models\CallLogProduct;
use App\Modules\Calls\Services\Contracts\CallLogServiceInterface;
use App\Modules\Calls\Services\Contracts\CallSheetExporterInterface;
use App\Modules\Calls\Support\CallSheetColumns;
use App\Modules\Users\Models\User;
use Symfony\Component\HttpFoundation\Response;

/**
 * The call report as a .csv, .xlsx or .xls download.
 *
 * Rows come from `CallLogService::streamForUser`, which carries the same
 * clamp and the same filters as the report on screen — so an admin gets every
 * call in the period and a telecaller gets their own, with no way for this
 * class to widen either.
 *
 * The filename carries the period, because a call report is always of a span
 * and two exports a week apart must not be the same file in a folder.
 */
class CallSheetExporter implements CallSheetExporterInterface
{
    public function __construct(private readonly CallLogServiceInterface $calls) {}

    public function download(User $viewer, array $filters, SheetFormat $format): Response
    {
        return SheetWriter::download(
            'calls',
            $format,
            CallSheetColumns::headings(),
            $this->rows($viewer, $filters),
            $filters['date_from'] ?? null,
            $filters['date_to'] ?? null,
        );
    }

    /**
     * A generator, so the lazy query stays lazy to the response: the writer
     * pulls a row, writes it and forgets it.
     *
     * @return iterable<int, array<int, mixed>>
     */
    private function rows(User $viewer, array $filters): iterable
    {
        $keys = CallSheetColumns::keys();

        foreach ($this->calls->streamForUser($viewer, $filters) as $call) {
            $cells = $this->cells($call);

            yield array_map(fn (string $key) => $cells[$key] ?? null, $keys);
        }
    }

    /**
     * One call as `column key => value`.
     *
     * Dates are dd-mm-yyyy with the time beside them, the panel's format
     * (the application runs in Asia/Kolkata, so these are already local), and
     * the note is written **whole** — the screen truncates it to 40
     * characters, and reading the full notes is half the reason to export.
     *
     * @return array<string, mixed>
     */
    private function cells(CallLog $call): array
    {
        return [
            'called_at' => $call->called_at?->format('d-m-Y h:i A'),
            'telecaller' => $call->telecaller?->name,
            'client' => $call->person?->name,
            'client_mobile' => $call->person?->mobile,
            'client_type' => $call->person?->typeLabel(),
            'client_city' => $call->person?->city,
            'status' => $call->statusLabel(),
            'follow_up_at' => $call->follow_up_at?->format('d-m-Y h:i A'),
            'follow_up_done_at' => $call->follow_up_done_at?->format('d-m-Y h:i A'),
            'products' => $this->products($call),
            'notes' => $call->notes,
        ];
    }

    /**
     * The products discussed, as one cell: "Paracetamol 500mg × 2; Herbal
     * tonic × 1 (custom)". Most calls have none, which reads as a blank
     * rather than an empty list.
     */
    private function products(CallLog $call): ?string
    {
        $lines = $call->products
            ->map(fn (CallLogProduct $line) => "{$line->productName()} × {$line->box_qty}"
                .($line->isCustom() ? ' (custom)' : ''))
            ->all();

        return $lines === [] ? null : implode('; ', $lines);
    }
}
