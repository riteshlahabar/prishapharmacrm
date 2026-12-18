<?php

namespace App\Modules\Persons\Services;

use App\Core\Support\Sheet\SheetFormat;
use App\Core\Support\Sheet\SheetWriter;
use App\Modules\ClientTypes\Services\Contracts\ClientTypeServiceInterface;
use App\Modules\Persons\Models\Person;
use App\Modules\Persons\Services\Contracts\ClientSheetExporterInterface;
use App\Modules\Persons\Services\Contracts\PersonServiceInterface;
use App\Modules\Persons\Support\ClientSheetColumns;
use App\Modules\Users\Models\User;
use Symfony\Component\HttpFoundation\Response;

/**
 * The client book as a .csv, .xlsx or .xls download.
 *
 * Rows come from `PersonService::streamForUser`, which carries the same clamp
 * and the same filters as the list on screen — so the file can never hold a
 * client the admin was not already looking at. Mapping a client onto a row is
 * all that lives here.
 */
class ClientSheetExporter implements ClientSheetExporterInterface
{
    public function __construct(
        private readonly PersonServiceInterface $persons,
        // For the template's example row: the slug it suggests has to be one
        // that really exists in this deployment, since the types are editable.
        private readonly ClientTypeServiceInterface $types,
    ) {}

    public function download(User $viewer, array $filters, SheetFormat $format): Response
    {
        $columns = ClientSheetColumns::exportable();

        return SheetWriter::download(
            'clients',
            $format,
            array_values($columns),
            $this->rows($viewer, $filters, array_keys($columns)),
            textColumns: ClientSheetColumns::textColumns(),
        );
    }

    public function template(SheetFormat $format): Response
    {
        $type = $this->types->activeOptions()->first()?->slug ?? 'doctor';

        return SheetWriter::download(
            'clients_import_template',
            $format,
            ClientSheetColumns::templateHeadings(),
            ClientSheetColumns::templateExamples($type),
            textColumns: ClientSheetColumns::textColumns(),
        );
    }

    /**
     * One row per client, in the column order the headings were written in.
     *
     * A generator, so the lazy query behind it stays lazy all the way to the
     * response: the writer pulls a row, writes it and forgets it.
     *
     * @param  array<int, string>  $keys
     * @return iterable<int, array<int, mixed>>
     */
    private function rows(User $viewer, array $filters, array $keys): iterable
    {
        foreach ($this->persons->streamForUser($viewer, $filters) as $client) {
            $cells = $this->cells($client);

            yield array_map(fn (string $key) => $cells[$key] ?? null, $keys);
        }
    }

    /**
     * A client as `column key => value`.
     *
     * Assignees are written as **e-mail addresses** and the type as its
     * **slug**, not their labels: those are the values the import reads back,
     * which is what makes an exported file editable and re-importable.
     *
     * @return array<string, mixed>
     */
    private function cells(Person $client): array
    {
        $others = $client->otherNumbers();

        return [
            'name' => $client->name,
            'type' => $client->type,
            'mobile' => $client->mobile,
            'mobile_2' => $others[0] ?? null,
            'mobile_3' => $others[1] ?? null,
            'mobile_4' => $others[2] ?? null,
            'mobile_5' => $others[3] ?? null,
            'email' => $client->email,
            'address' => $client->address,
            'area' => $client->area,
            'landmark' => $client->landmark,
            'city' => $client->city,
            'state' => $client->state,
            'pincode' => $client->pincode,
            'specialization' => $client->specialization,
            'assigned_mr' => $client->assignedMr?->email,
            'assigned_telecaller' => $client->assignedTelecaller?->email,
            'is_active' => $client->is_active ? 'active' : 'inactive',
            // dd-mm-yyyy, the panel's format everywhere (config/app.php puts
            // the application in Asia/Kolkata, so this is already local).
            'created_at' => $client->created_at?->format('d-m-Y'),
        ];
    }
}
