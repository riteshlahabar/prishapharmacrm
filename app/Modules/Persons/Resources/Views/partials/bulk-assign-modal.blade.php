{{--
    Assign: the ticked clients to an MR, a telecaller or both. Its own form,
    outside the filter and delete forms; bulk-assign-script adds the ids.
--}}
<div class="modal fade" id="bulk-assign-modal" tabindex="-1" aria-labelledby="bulk-assign-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="clients-bulk-assign" method="POST" action="{{ route('clients.bulk-assign') }}">
            @csrf @method('PATCH')
            <div class="modal-header">
                <h5 class="modal-title" id="bulk-assign-title">Assign <span class="js-client-count">0</span> client(s)</h5>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                @if($errors->bulkAssign->has('ids*'))
                <div class="alert alert-danger" role="alert">{{ $errors->bulkAssign->first('ids*') }}</div>
                @endif
                <p class="f-light">Choose an MR, a telecaller or both. Left blank means no change.</p>
                @foreach([
                    ['assigned_mr_id', 'MR', $mrOptions],
                    ['assigned_telecaller_id', 'Telecaller', $telecallerOptions],
                ] as [$field, $label, $options])
                <div class="mb-3">
                    <label class="form-label" for="bulk_{{ $field }}">{{ $label }}</label>
                    <select class="form-select @error($field, 'bulkAssign') is-invalid @enderror"
                            id="bulk_{{ $field }}" name="{{ $field }}">
                        <option value="">Do not change</option>
                        @foreach($options as $option)
                        <option value="{{ $option->id }}" @selected($errors->bulkAssign->any() && old($field) == $option->id)>{{ $option->name }}</option>
                        @endforeach
                    </select>
                    @error($field, 'bulkAssign')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
                @endforeach
            </div>
            <div class="modal-footer">
                <button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary" type="submit">Save</button>
            </div>
        </form>
    </div>
</div>
