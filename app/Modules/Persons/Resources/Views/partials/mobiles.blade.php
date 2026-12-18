{{--
    The client's numbers: the primary `mobile`, then up to four more as
    `other_mobiles[]`, added and removed by partials/mobiles-script.

    The hidden input is what makes "I removed them all" arrive: with no boxes
    left the browser would send nothing, and nothing means "unchanged".

    Expects: $person (the model being edited, or null on create).
--}}
@php
    $maxOthers = App\Modules\Persons\Support\MobileNumbers::MAX_OTHERS;
    $others = session()->hasOldInput()
        ? (array) (old('other_mobiles') ?? [])
        : ($person?->otherNumbers() ?? []);
@endphp
{{-- No star and no `required`: a client may be on record with no number yet.
     One client per number all the same, so the field says so rather than
     leaving the error to explain. --}}
<label class="form-label" for="mobile">Mobile</label>
<input class="form-control @error('mobile') is-invalid @enderror" id="mobile" type="text"
       name="mobile" value="{{ old('mobile', $person->mobile ?? '') }}">
@error('mobile')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror

<input type="hidden" name="other_mobiles" value="">
<div id="other-mobiles" data-max="{{ $maxOthers }}">
    @foreach($others as $index => $number)
        @include('persons::partials.mobile-row', [
            'index' => $index,
            'number' => is_string($number) ? $number : '',
            'error' => $errors->first("other_mobiles.{$index}"),
        ])
    @endforeach
</div>
<template id="other-mobile-template">
    @include('persons::partials.mobile-row', ['index' => '__INDEX__', 'number' => '', 'error' => ''])
</template>
@error('other_mobiles')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror

<button class="btn btn-light btn-sm mt-2" id="add-mobile" type="button">
    <i data-feather="plus"></i> Add another number
</button>
<div class="form-text">Optional, up to {{ $maxOthers + 1 }} numbers. No two clients may share a number.</div>
