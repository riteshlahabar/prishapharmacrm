@php
    $attendance = $day['attendance'];
    $isToday = $date === now()->toDateString();
@endphp

@include('partials.stat-chips', ['stats' => [
    ['label' => 'Visits', 'value' => $day['totals']['visits'], 'colour' => 'primary'],
    ['label' => 'Clients', 'value' => $day['totals']['clients'], 'colour' => 'info'],
    ['label' => 'Sale', 'value' => \App\Core\Support\Money::format($day['totals']['sale'], 2), 'colour' => 'success'],
]])

<div class="d-flex flex-wrap gap-4 mb-4">
    @if($attendance?->isCheckedIn())
        <div>
            <span class="f-light">Check in</span>
            <strong>{{ $attendance->check_in_at->format('g:i A') }}</strong>
            @include('attendance::partials.map-link', ['lat' => $attendance->check_in_lat, 'lng' => $attendance->check_in_lng])
        </div>
        <div>
            <span class="f-light">Check out</span>
            <strong>{{ $attendance->check_out_at?->format('g:i A') ?? ($isToday ? 'Still on duty' : 'Not checked out') }}</strong>
            @include('attendance::partials.map-link', ['lat' => $attendance->check_out_lat, 'lng' => $attendance->check_out_lng])
        </div>
        <div><span class="f-light">Worked</span> <strong>{{ $attendance->workedLabel() }}</strong></div>
    @else
        <div class="f-light">No check-in on this day.</div>
    @endif
</div>

<div class="table-responsive">
    <table class="table table-hover table-striped align-middle">
        <thead>
            <tr>
                <th>In – Out</th>
                <th>Client</th>
                <th class="text-end">Total Visits</th>
                <th>Place</th>
                <th>Purpose</th>
                <th>Products</th>
                <th class="text-end">Amount</th>
                <th>Notes</th>
                <th>Photo</th>
            </tr>
        </thead>
        <tbody>
            @forelse($day['visits'] as $visit)
            <tr>
                <td class="text-nowrap">{{ $visit->inTimeLabel() }} – {{ $visit->outTimeLabel() }}</td>
                <td>
                    @can('visits.view')
                        <a class="fw-bold" href="{{ route('visits.show', $visit->id) }}">{{ $visit->person?->name ?? '—' }}</a>
                    @else
                        <span class="fw-bold">{{ $visit->person?->name ?? '—' }}</span>
                    @endcan
                </td>
                <td class="text-end">{{ $day['visits_to_date'][$visit->person_id] }}</td>
                <td style="min-width: 220px">
                    {{ $visit->locationLabel() }}
                    @include('attendance::partials.map-link', ['lat' => $visit->latitude, 'lng' => $visit->longitude])
                </td>
                <td>{{ $visit->purposeLabel() }}</td>
                <td style="min-width: 220px">@include('reports::daily._products', ['lines' => $visit->products])</td>
                <td class="text-end text-nowrap">
                    {{ $visit->products->isEmpty() ? '—' : \App\Core\Support\Money::format($visit->products->sum(fn ($line) => $line->lineTotal()), 2) }}
                </td>
                <td style="min-width: 220px; white-space: pre-line">{{ $visit->notes ?? '—' }}</td>
                <td>
                    @if($visit->hasPhoto() && auth()->user()->can('visits.view'))
                        <a href="{{ route('visits.photo', $visit->id) }}" target="_blank" rel="noopener noreferrer">View photo</a>
                    @else
                        <span class="f-light">{{ $visit->hasPhoto() ? 'Captured' : '—' }}</span>
                    @endif
                </td>
            </tr>
            @empty
            <tr><td class="text-center py-4" colspan="9">No visits on this day.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
