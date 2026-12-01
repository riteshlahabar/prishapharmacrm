<?php

namespace App\Core\Http\Requests;

use App\Core\Support\Sheet\SheetFormat;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The upload every import screen posts: one spreadsheet, .csv, .xlsx or .xls.
 *
 * Shared rather than restated per module, so the size cap, the accepted
 * formats and the wording of a refusal cannot drift between Clients and
 * Products. Authorization stays with the route's `permission:` middleware.
 *
 * `mimes:` checks the file's **real** type, not its name — a renamed .exe is
 * refused here rather than at the reader.
 */
class ImportFileRequest extends FormRequest
{
    /** 8 MB: a .xlsx of a few thousand clients is well under one. */
    public const MAX_KILOBYTES = 8192;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', SheetFormat::uploadRule(), 'max:'.self::MAX_KILOBYTES],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Please choose a file to import.',
            'file.mimes' => 'The file must be a .csv, .xlsx or .xls spreadsheet.',
            'file.max' => 'The file may not be larger than '.(self::MAX_KILOBYTES / 1024).' MB.',
        ];
    }

    public function attributes(): array
    {
        return ['file' => 'import file'];
    }

    /** Where the upload landed on disk, for the importer to read. */
    public function uploadedPath(): string
    {
        return $this->file('file')->getRealPath();
    }

    /**
     * Which of the three formats this upload is, by its extension —
     * guessed from the content where the client sent none.
     *
     * Not `format()`: that is Illuminate\Http\Request\u0027s own method for
     * content negotiation, and overriding it breaks the response pipeline.
     */
    public function sheetFormat(): SheetFormat
    {
        $file = $this->file('file');

        return SheetFormat::fromExtension($file->getClientOriginalExtension())
            ?? SheetFormat::fromExtension($file->guessExtension())
            ?? SheetFormat::Csv;
    }
}
