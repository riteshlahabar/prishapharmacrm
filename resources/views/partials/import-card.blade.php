{{--
    The import screen, shared by every master that takes a file.

    One card, three parts: the upload, the column reference, and the result of
    the last run. Shared rather than copied per module so that the accepted
    formats, the wording and the result table cannot drift apart.

    Expects:
      $noun         "client" — what one row is, for the prose
      $postRoute    where the form posts
      $templateUrl  closure: fn (string $format) => url for the template
      $columns      array<string, string>  column key => label
      $required     array<int, string>     the compulsory keys, starred here
      $report       App\Core\Support\Sheet\ImportReport|null
      $backRoute    the list this import belongs to
      $keyColumn    the column a row is matched on, for the upsert note
      $keyNote      optional: one more sentence under that note, for a module
                    whose key column may be blank
--}}
<div class="card">
    <div class="card-header">
        <div class="card-toolbar">
            <div>
                <h5>Import {{ $noun }}s</h5>
                <span class="f-light">
                    Upload a <strong>.csv</strong>, <strong>.xlsx</strong> or <strong>.xls</strong> file —
                    a row whose <strong>{{ $keyColumn }}</strong> is already on record is updated, the rest are added
                    @isset($keyNote)<br>{{ $keyNote }}@endisset
                </span>
            </div>
            <div class="card-toolbar-actions">
                <a class="btn btn-light" href="{{ $backRoute }}">
                    <i data-feather="arrow-left"></i> Back to {{ $noun }}s
                </a>
            </div>
        </div>
    </div>

    <div class="card-body">
        <div class="row g-4">
            <div class="col-lg-5">
                <form method="POST" action="{{ $postRoute }}" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="file">
                            File <span class="txt-danger">*</span>
                        </label>
                        <input class="form-control @error('file') is-invalid @enderror" id="file" type="file"
                               name="file" accept=".csv,.xlsx,.xls" required autofocus>
                        @error('file')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">
                            Up to {{ (int) (App\Core\Http\Requests\ImportFileRequest::MAX_KILOBYTES / 1024) }} MB
                            and {{ number_format(App\Core\Support\Sheet\RowImporter::MAX_ROWS) }} rows per file.
                            The first row must be the headings.
                        </div>
                    </div>
                    <button class="btn btn-primary" type="submit">
                        <i data-feather="upload"></i> Import
                    </button>
                </form>

                <hr class="my-4">

                <h6>Start from the template</h6>
                <p class="f-light mb-2">
                    It carries the headings and one filled-in example row.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    @foreach(App\Core\Support\Sheet\SheetFormat::cases() as $format)
                        <a class="btn btn-outline-primary btn-sm" href="{{ $templateUrl($format->value) }}">
                            <i data-feather="download"></i> {{ $format->label() }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="col-lg-7">
                <h6>Columns</h6>
                <p class="f-light">
                    A <span class="txt-danger">*</span> marks a compulsory column. Order does not matter —
                    the headings are read by name — and a column you have nothing to put in may be left out.
                </p>
                <div class="table-responsive">
                    <table class="table table-sm table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Heading</th>
                                <th>Field name</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($columns as $key => $label)
                            <tr>
                                {{-- The star is glued to the label: "Mobile *" with a line
                                     break between them wraps on a narrow screen and reads
                                     as a column of its own. --}}
                                <td class="fw-bold">{{ $label }}@if(in_array($key, $required, true))<span class="txt-danger">*</span>@endif</td>
                                <td class="f-light"><code>{{ $key }}</code></td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @if($report)
        <hr class="my-4">

        <h6>Last import</h6>

        @if($report->isFatal())
            <div class="alert alert-danger" role="alert">{{ $report->fatalMessage() }}</div>
        @else
            @include('partials.stat-chips', ['stats' => [
                ['label' => 'Added', 'value' => $report->created(), 'colour' => 'success'],
                ['label' => 'Updated', 'value' => $report->updated(), 'colour' => 'primary'],
                ['label' => 'Unchanged', 'value' => $report->skipped(), 'colour' => 'secondary'],
                ['label' => 'Failed', 'value' => $report->failedCount(), 'colour' => 'danger'],
            ]])
        @endif

        @if($report->failures() !== [])
        <div class="table-responsive mt-3">
            <table class="table table-sm table-striped align-middle">
                <thead>
                    <tr>
                        <th style="width: 10%">Row</th>
                        <th>Why it was not imported</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($report->failures() as $failure)
                    <tr>
                        <td class="fw-bold">{{ $failure['line'] }}</td>
                        <td class="txt-danger">{{ $failure['message'] }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($report->unlisted() > 0)
            <p class="f-light">
                and {{ number_format($report->unlisted()) }} more — fix these first, then import the file again.
            </p>
        @endif
        @endif
        @endif
    </div>
</div>
