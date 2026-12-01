{{--
    The standard address card on the client form: address, area, landmark,
    city, state, pincode — the Indian postal shape, in postal order.

    Its own partial so the form view stays readable and a seventh line is one
    edit here. Every field is optional on purpose: a client may be on record
    with a name and a mobile only, and the rows converted from the old
    `customers` table arrive with nothing but a first line.

    Expects: $person (the model being edited, or null on create).
--}}
<div class="card">
    <div class="card-header">
        <h5>Address</h5>
        <span class="f-light">
            What the medical rep needs to find the place — every line optional.
        </span>
    </div>

    <div class="card-body row g-3">
        <div class="col-12">
            <label class="form-label" for="address">Address</label>
            <textarea class="form-control @error('address') is-invalid @enderror" id="address"
                      name="address" rows="2"
                      placeholder="Shop / flat, building, street">{{ old('address', $person->address ?? '') }}</textarea>
            @error('address')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-6">
            <label class="form-label" for="area">Area</label>
            <input class="form-control @error('area') is-invalid @enderror" id="area" type="text"
                   name="area" value="{{ old('area', $person->area ?? '') }}"
                   placeholder="Locality, colony or sector">
            @error('area')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-6">
            <label class="form-label" for="landmark">Landmark</label>
            <input class="form-control @error('landmark') is-invalid @enderror" id="landmark" type="text"
                   name="landmark" value="{{ old('landmark', $person->landmark ?? '') }}"
                   placeholder="Opposite Ruby Hall Clinic">
            @error('landmark')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-4">
            <label class="form-label" for="city">City</label>
            <input class="form-control @error('city') is-invalid @enderror" id="city" type="text"
                   name="city" value="{{ old('city', $person->city ?? '') }}" placeholder="Pune">
            @error('city')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-4">
            <label class="form-label" for="state">State</label>
            {{-- A suggestion list, not a select: the column is free text so
                 that a client added from a phone can be saved whatever the
                 rep typed (Persons\Support\IndianStates). --}}
            <input class="form-control @error('state') is-invalid @enderror" id="state" type="text"
                   name="state" value="{{ old('state', $person->state ?? '') }}"
                   list="state-options" autocomplete="address-level1" placeholder="Maharashtra">
            <datalist id="state-options">
                @foreach($stateOptions as $state)
                    <option value="{{ $state }}"></option>
                @endforeach
            </datalist>
            @error('state')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-4">
            <label class="form-label" for="pincode">Pincode</label>
            <input class="form-control @error('pincode') is-invalid @enderror" id="pincode" type="text"
                   name="pincode" value="{{ old('pincode', $person->pincode ?? '') }}"
                   inputmode="numeric" maxlength="6" pattern="[0-9]{6}" placeholder="411001">
            @error('pincode')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            <div class="form-text">Six digits.</div>
        </div>
    </div>
</div>
