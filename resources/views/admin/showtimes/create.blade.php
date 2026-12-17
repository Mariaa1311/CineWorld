@extends('layouts.app')
@section('title', 'Add showtime')
@section('content')
<div class="mb-4"><h1 class="h3 mb-1">Schedule a showtime</h1><p class="text-secondary mb-0">A 15-minute cleaning buffer is automatically reserved after each movie.</p></div>
<div class="card"><div class="card-body p-4"><form method="POST" action="{{ route('admin.showtimes.store') }}">@csrf
<div class="row g-3">
<div class="col-md-6"><label class="form-label" for="movie_id">Movie</label><select id="movie_id" name="movie_id" class="form-select @error('movie_id') is-invalid @enderror" required><option value="">Choose a movie</option>@foreach ($movies as $movie)<option value="{{ $movie->id }}" @selected(old('movie_id') == $movie->id)>{{ $movie->title }} ({{ $movie->duration_minutes }} min)</option>@endforeach</select>@error('movie_id')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
<div class="col-md-6"><label class="form-label" for="hall_id">Cinema hall</label><select id="hall_id" name="hall_id" class="form-select @error('hall_id') is-invalid @enderror" required><option value="">Choose a hall</option>@foreach ($halls as $hall)<option value="{{ $hall->id }}" @selected(old('hall_id') == $hall->id)>{{ $hall->name }} · {{ $hall->capacity() }} seats</option>@endforeach</select>@error('hall_id')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
<div class="col-md-6"><label class="form-label" for="starts_at">Start date and time</label><input type="datetime-local" id="starts_at" name="starts_at" min="{{ now()->format('Y-m-d\TH:i') }}" value="{{ old('starts_at') }}" class="form-control @error('starts_at') is-invalid @enderror" required>@error('starts_at')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
<div class="col-md-6"><label class="form-label" for="price">Ticket price (USD)</label><div class="input-group"><span class="input-group-text">$</span><input type="number" step="0.01" min="0" max="999" id="price" name="price" value="{{ old('price', '10.00') }}" class="form-control @error('price') is-invalid @enderror" required></div>@error('price')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
</div><div class="mt-4 d-flex gap-2"><button class="btn btn-warning">Save showtime</button><a href="{{ route('admin.showtimes.index') }}" class="btn btn-outline-secondary">Cancel</a></div>
</form></div></div>
@endsection
