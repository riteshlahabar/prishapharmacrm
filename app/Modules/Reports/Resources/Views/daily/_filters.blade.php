{{-- Who and which day. The export menu carries the query string, so the file
     is always the page it was clicked on. --}}
<form class="filter-bar row g-2" method="GET" action="{{ route('reports.daily-activity') }}">
    <div class="col-md-4">
        <label class="form-label f-light" for="user_id">MR / Telecaller</label>
        <select class="form-select @error('user_id') is-invalid @enderror" id="user_id" name="user_id"
                @error('user_id') autofocus @enderror>
            <option value="">{{ auth()->user()->isAdmin() ? 'Everyone' : 'Day total' }}</option>
            @foreach($people->groupBy(fn ($person) => $person->roleLabel()) as $role => $group)
            <optgroup label="{{ $role }}">
                @foreach($group as $person)
                <option value="{{ $person->id }}" @selected($userId === $person->id)>{{ $person->name }}</option>
                @endforeach
            </optgroup>
            @endforeach
        </select>
        @error('user_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label f-light" for="date">Date</label>
        <input class="form-control @error('date') is-invalid @enderror" id="date" type="date" name="date"
               value="{{ $date }}" max="{{ now()->toDateString() }}" @error('date') autofocus @enderror>
        @error('date')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    @if(($sort ?? '') !== '')
    <input type="hidden" name="sort" value="{{ $sort }}">
    @endif
    <div class="col-12 mt-3 d-flex flex-wrap gap-2">
        <button class="btn btn-outline-primary" type="submit">
            <i data-feather="search"></i> Show
        </button>
        <a class="btn btn-light" href="{{ route('reports.daily-activity', array_filter(['user_id' => $userId])) }}">Today</a>
        @can('reports.export')
            @include('partials.export-menu', ['route' => 'reports.daily-activity.export', 'label' => 'Download'])
        @endcan
    </div>
</form>
