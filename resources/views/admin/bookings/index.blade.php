@extends('layouts.app')
@section('title', 'Manage Bookings · CineWorld')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
    <div><h1 class="h2 mb-1">Bookings & reports</h1><p class="text-secondary mb-0">Search, filter and export cinema activity.</p></div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-success" href="{{ route('admin.bookings.revenue-export', request()->query()) }}">Export revenue CSV</a>
        <a class="btn btn-warning" href="{{ route('admin.bookings.export', request()->query()) }}">Export bookings CSV</a>
    </div>
</div>
<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="card h-100"><div class="card-body"><div class="small text-secondary">Matching bookings</div><div class="fs-3 fw-bold">{{ number_format($summary['count']) }}</div></div></div></div>
    <div class="col-md-4"><div class="card h-100"><div class="card-body"><div class="small text-secondary">Confirmed revenue in range</div><div class="fs-3 fw-bold text-success">${{ number_format($summary['confirmed_revenue'], 2) }}</div></div></div></div>
    <div class="col-md-4"><div class="card h-100"><div class="card-body"><div class="small text-secondary">Successful payments</div><div class="fs-3 fw-bold">{{ number_format($summary['successful_payments']) }}</div></div></div></div>
</div>
<form method="GET" action="{{ route('admin.bookings.index') }}" class="row g-2 align-items-end mb-3">
    <div class="col-lg-3"><label class="form-label" for="q">Search</label><input id="q" class="form-control" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Reference, customer, email or movie"></div>
    <div class="col-sm-6 col-lg-2"><label class="form-label" for="status">Status</label><select id="status" class="form-select" name="status"><option value="">All statuses</option>@foreach(['confirmed'=>'Confirmed','cancelled'=>'Cancelled','pending_payment'=>'Awaiting payment','payment_failed'=>'Payment failed','expired'=>'Expired'] as $value=>$label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></div>
    <div class="col-sm-6 col-lg-2"><label class="form-label" for="from">From date</label><input id="from" type="date" class="form-control" name="from" value="{{ $filters['from'] ?? '' }}"></div>
    <div class="col-sm-6 col-lg-2"><label class="form-label" for="to">To date</label><input id="to" type="date" class="form-control" name="to" value="{{ $filters['to'] ?? '' }}"></div>
    <div class="col-sm-6 col-lg-3"><button class="btn btn-warning">Apply filters</button> <a href="{{ route('admin.bookings.index') }}" class="btn btn-outline-secondary">Reset</a></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Reference</th><th>Customer</th><th>Movie / screening</th><th>Seats</th><th>Total</th><th>Payment</th><th>Status</th></tr></thead><tbody>
@forelse ($bookings as $booking)
<tr><td class="fw-semibold">{{ $booking->reference }}<div class="small text-secondary">{{ $booking->created_at->format('M j, Y H:i') }}</div></td><td>{{ $booking->user->name }}<div class="small text-secondary">{{ $booking->user->email }}</div></td><td>{{ $booking->showtime->movie->title }}<div class="small text-secondary">{{ $booking->showtime->starts_at->format('M j · g:i A') }} · {{ $booking->showtime->hall->name }}</div></td><td>{{ $booking->seats->pluck('seat')->sort(SORT_NATURAL)->implode(', ') ?: '—' }}</td><td>${{ number_format($booking->total_price, 2) }}</td><td>{{ $booking->payment ? ucfirst($booking->payment->status) . ' · ' . strtoupper(str_replace('_', ' ', $booking->payment->payment_method)) : '—' }}</td><td><span class="badge {{ $booking->status === 'confirmed' ? 'text-bg-success' : ($booking->status === 'pending_payment' ? 'text-bg-warning' : 'text-bg-secondary') }}">{{ ucfirst(str_replace('_', ' ', $booking->status)) }}</span></td></tr>
@empty<tr><td colspan="7" class="text-center text-secondary py-4">No bookings match your filters.</td></tr>@endforelse
</tbody></table></div></div><div class="mt-3">{{ $bookings->links() }}</div>
@endsection
