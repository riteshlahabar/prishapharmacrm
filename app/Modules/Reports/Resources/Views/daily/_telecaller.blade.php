@include('partials.stat-chips', ['stats' => [
    ['label' => 'Calls', 'value' => $day['totals']['calls'], 'colour' => 'primary'],
    ['label' => 'Clients', 'value' => $day['totals']['clients'], 'colour' => 'info'],
    ['label' => 'Converted', 'value' => $day['totals']['converted'], 'colour' => 'warning'],
    ['label' => 'Sale', 'value' => \App\Core\Support\Money::format($day['totals']['sale'], 2), 'colour' => 'success'],
]])

{{-- A telecaller does not check in, so this is when the calls ran and not a shift. --}}
@if($day['calls']->isNotEmpty())
<div class="d-flex flex-wrap gap-4 mb-4">
    <div><span class="f-light">First call</span> <strong>{{ $day['calls']->first()->called_at->format('g:i A') }}</strong></div>
    <div><span class="f-light">Last call</span> <strong>{{ $day['calls']->last()->called_at->format('g:i A') }}</strong></div>
</div>
@endif

<div class="table-responsive">
    <table class="table table-hover table-striped align-middle">
        <thead>
            <tr>
                <th>Time</th>
                <th>Client</th>
                <th class="text-end">Total Calls</th>
                <th>Number</th>
                <th>Status</th>
                <th>Notes</th>
                <th>Call back</th>
                <th>Products</th>
                <th class="text-end">Amount</th>
            </tr>
        </thead>
        <tbody>
            @forelse($day['calls'] as $call)
            <tr>
                <td class="text-nowrap">{{ $call->called_at->format('g:i A') }}</td>
                <td>
                    @can('calls.view')
                        <a class="fw-bold" href="{{ route('calls.show', $call->id) }}">{{ $call->person?->name ?? '—' }}</a>
                    @else
                        <span class="fw-bold">{{ $call->person?->name ?? '—' }}</span>
                    @endcan
                </td>
                <td class="text-end">{{ $day['calls_to_date'][$call->person_id] }}</td>
                <td class="text-nowrap">{{ $call->person?->allNumbers()[0] ?? '—' }}</td>
                <td><span class="badge badge-light-{{ $call->statusBadge() }}">{{ $call->statusLabel() }}</span></td>
                <td style="min-width: 220px; white-space: pre-line">{{ $call->notes ?? '—' }}</td>
                <td class="text-nowrap">{{ $call->follow_up_at?->format('d/m/Y g:i A') ?? '—' }}</td>
                <td style="min-width: 220px">@include('reports::daily._products', ['lines' => $call->products])</td>
                <td class="text-end text-nowrap">
                    {{ $call->products->isEmpty() ? '—' : \App\Core\Support\Money::format($call->products->sum(fn ($line) => $line->lineTotal()), 2) }}
                </td>
            </tr>
            @empty
            <tr><td class="text-center py-4" colspan="9">No calls on this day.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<h5 class="mt-4 mb-3">Messages to MRs</h5>
<div class="table-responsive">
    <table class="table table-hover table-striped align-middle">
        <thead>
            <tr>
                <th>Time</th>
                <th>Message</th>
                <th>Client</th>
                <th>Sent to</th>
            </tr>
        </thead>
        <tbody>
            @forelse($day['messages'] as $message)
            <tr>
                <td class="text-nowrap">{{ $message->created_at->format('g:i A') }}</td>
                <td style="min-width: 260px">
                    <strong>{{ $message->subject }}</strong>
                    <div style="white-space: pre-line">{{ $message->body }}</div>
                </td>
                <td>{{ $message->person?->name ?? '—' }}</td>
                <td>{{ $message->recipient?->name ?? '—' }}</td>
            </tr>
            @empty
            <tr><td class="text-center py-4" colspan="4">No messages sent on this day.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
