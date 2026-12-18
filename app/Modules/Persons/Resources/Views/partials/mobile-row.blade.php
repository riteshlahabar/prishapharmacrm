{{-- One extra number. Expects: $index, $number, $error ('' when it is fine). --}}
<div class="js-mobile-row mt-2">
    <div class="input-group">
        <input class="form-control {{ $error !== '' ? 'is-invalid' : '' }}" type="text"
               name="other_mobiles[{{ $index }}]" value="{{ $number }}" aria-label="Another mobile number">
        <button class="btn btn-outline-danger js-remove-mobile" type="button"
                title="Remove this number" aria-label="Remove this number">
            <i data-feather="x"></i>
        </button>
    </div>
    @if($error !== '')<div class="invalid-feedback d-block">{{ $error }}</div>@endif
</div>
