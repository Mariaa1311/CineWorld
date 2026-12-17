@extends('layouts.app')
@section('title', 'Customer management')
@section('content')
<div class="mb-4"><h1 class="h2 mb-1">Customer management</h1><p class="text-secondary mb-0">Registered customer accounts and booking activity.</p></div>
<form method="GET" class="row g-2 mb-3"><div class="col-md-6"><input class="form-control" name="q" value="{{ request('q') }}" placeholder="Search customer name or email"></div><div class="col-auto"><button class="btn btn-warning">Search</button> <a href="{{ route('admin.customers.index') }}" class="btn btn-outline-secondary">Reset</a></div></form>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Customer</th><th>Email</th><th>Bookings</th><th>Joined</th></tr></thead><tbody>
@forelse ($customers as $customer)<tr><td class="fw-semibold">{{ $customer->name }}</td><td>{{ $customer->email }}</td><td>{{ $customer->bookings_count }}</td><td>{{ $customer->created_at->format('M j, Y') }}</td></tr>
@empty<tr><td colspan="4" class="text-center text-secondary py-4">No customers found.</td></tr>@endforelse
</tbody></table></div></div><div class="mt-3">{{ $customers->links() }}</div>
@endsection
