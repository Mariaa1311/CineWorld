@extends('layouts.app')
@section('title', 'Admin Dashboard')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4"><div><h1 class="h2 mb-1">Admin Dashboard</h1><p class="text-secondary mb-0">An overview of CineWorld activity.</p></div><div class="d-flex gap-2"><a href="{{ route('admin.movies.create') }}" class="btn btn-outline-warning">Add movie</a><a href="{{ route('admin.showtimes.create') }}" class="btn btn-warning">Add showtime</a></div></div>

<div class="row g-3 mb-4">
    @foreach ([['Movies', $stats['movies']], ['Upcoming showtimes', $stats['upcoming_showtimes']], ['Confirmed bookings', $stats['bookings']], ['Confirmed revenue', '$'.number_format($stats['revenue'], 2)], ["Today's bookings", $stats['today_bookings']], ["Today's revenue", '$'.number_format($stats['today_revenue'], 2)], ['Awaiting payment', $stats['pending_payments']], ['Tickets checked in', $stats['checked_in']]] as [$label, $value])
        <div class="col-6 col-xl-4 col-xxl-2"><div class="card h-100"><div class="card-body"><div class="small text-secondary">{{ $label }}</div><div class="fs-3 fw-bold mt-2">{{ $value }}</div></div></div></div>
    @endforeach
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-8"><div class="card h-100"><div class="card-body"><h2 class="h5 mb-3">Revenue · Last 6 months</h2>
        @php($maxRevenue = max(1, $months->max('revenue')))
        <div class="d-flex align-items-end gap-3" style="height:190px">
            @foreach ($months as $month)
                <div class="flex-fill text-center h-100 d-flex flex-column justify-content-end">
                    <div class="small text-secondary mb-1">${{ number_format($month['revenue'], 0) }}</div>
                    <div class="bg-warning rounded-top mx-auto" style="width: min(100%, 48px); height: {{ max(4, ($month['revenue'] / $maxRevenue) * 125) }}px" title="{{ $month['label'] }}: ${{ number_format($month['revenue'], 2) }}"></div>
                    <div class="small text-secondary mt-2">{{ $month['label'] }}</div>
                </div>
            @endforeach
        </div>
    </div></div></div>
    <div class="col-lg-4"><div class="card h-100"><div class="card-body"><h2 class="h5">Quick links</h2><div class="list-group list-group-flush"><a class="list-group-item list-group-item-action px-0" href="{{ route('admin.movies.index') }}">Manage movies</a><a class="list-group-item list-group-item-action px-0" href="{{ route('admin.showtimes.index') }}">Manage showtimes</a><a class="list-group-item list-group-item-action px-0" href="{{ route('admin.bookings.index') }}">Manage bookings</a><a class="list-group-item list-group-item-action px-0" href="{{ route('admin.tickets.verify') }}">Verify tickets</a><a class="list-group-item list-group-item-action px-0" href="{{ route('admin.customers.index') }}">Manage customers</a></div><div class="small text-secondary mt-3">Registered customers: {{ $stats['customers'] }}</div></div></div></div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6"><div class="card h-100"><div class="card-body"><h2 class="h5 mb-3">Payment methods</h2>
        @forelse($paymentMethods as $method)
            <div class="d-flex justify-content-between border-bottom py-2"><span>{{ strtoupper(str_replace('_',' ',$method->payment_method)) }} <small class="text-secondary">({{ $method->payments_count }})</small></span><strong>${{ number_format($method->total_amount,2) }}</strong></div>
        @empty <p class="text-secondary mb-0">No successful payments yet.</p> @endforelse
    </div></div></div>
    <div class="col-lg-6"><div class="card h-100"><div class="card-body"><h2 class="h5 mb-3">Cinema operations</h2>
        <div class="d-flex justify-content-between py-2 border-bottom"><span>Pending payment reservations</span><strong>{{ $stats['pending_payments'] }}</strong></div>
        <div class="d-flex justify-content-between py-2"><span>Tickets checked in</span><strong>{{ $stats['checked_in'] }}</strong></div>
        <a href="{{ route('admin.tickets.verify') }}" class="btn btn-outline-warning btn-sm mt-2">Open ticket verification</a>
    </div></div></div>
</div>

<div class="card mb-4"><div class="card-body"><h2 class="h5 mb-3">Daily performance · Last 7 days</h2><div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>Date</th><th>Confirmed bookings</th><th>Revenue</th></tr></thead><tbody>@foreach ($daily as $day)<tr><td>{{ $day['date'] }} ({{ $day['label'] }})</td><td>{{ $day['bookings'] }}</td><td>${{ number_format($day['revenue'], 2) }}</td></tr>@endforeach</tbody></table></div></div></div>

<div class="row g-4 mb-4"><div class="col-lg-4"><div class="card h-100"><div class="card-body"><h2 class="h5 mb-3">Most popular movies</h2>@forelse ($topMovies as $movie)<div class="d-flex justify-content-between border-bottom py-2"><span>{{ $movie->title }}</span><strong>{{ $movie->seats_sold }} seats</strong></div>@empty<p class="text-secondary mb-0">No seat sales yet.</p>@endforelse</div></div></div></div>

<div class="card"><div class="card-body"><h2 class="h5 mb-3">Recent bookings</h2><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Reference</th><th>Customer</th><th>Movie</th><th>Seats</th><th>Total</th><th>Status</th><th></th></tr></thead><tbody>
@forelse ($recent as $booking)
<tr><td class="fw-semibold">{{ $booking->reference }}</td><td>{{ $booking->user->name }}</td><td>{{ $booking->showtime->movie->title }}</td><td>{{ $booking->seats->pluck('seat')->sort(SORT_NATURAL)->implode(', ') ?: '—' }}</td><td>${{ number_format($booking->total_price, 2) }}</td><td><span class="badge {{ $booking->status === 'confirmed' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ ucfirst($booking->status) }}</span></td><td><a href="{{ route('admin.bookings.index', ['q' => $booking->reference]) }}" class="btn btn-sm btn-outline-secondary">View</a></td></tr>
@empty
<tr><td colspan="7" class="text-secondary text-center py-4">No bookings yet.</td></tr>
@endforelse
</tbody></table></div></div></div>
@endsection
