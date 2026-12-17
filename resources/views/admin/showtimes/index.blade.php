@extends('layouts.app')
@section('title', 'Manage showtimes')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><h1 class="h3 mb-1">Showtime management</h1><p class="text-secondary mb-0">Upcoming screenings and seat sales.</p></div><a href="{{ route('admin.showtimes.create') }}" class="btn btn-warning">Add showtime</a></div>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>When</th><th>Movie</th><th>Hall</th><th>Price</th><th>Seats sold</th><th></th></tr></thead><tbody>
@forelse ($showtimes as $showtime)<tr><td>{{ $showtime->starts_at->format('D, M j · g:i A') }}</td><td class="fw-semibold">{{ $showtime->movie->title }}</td><td>{{ $showtime->hall->name }}</td><td>${{ number_format($showtime->price, 2) }}</td><td>{{ $showtime->seats_count }} / {{ $showtime->hall->capacity() }}</td><td class="text-end"><form method="POST" action="{{ route('admin.showtimes.destroy', $showtime) }}" onsubmit="return confirm('Delete this showtime?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" @disabled($showtime->bookings_count > 0)>Delete</button></form></td></tr>
@empty<tr><td colspan="6" class="text-secondary text-center py-4">No upcoming showtimes.</td></tr>@endforelse
</tbody></table></div></div>
<div class="mt-3">{{ $showtimes->links() }}</div>
@endsection
