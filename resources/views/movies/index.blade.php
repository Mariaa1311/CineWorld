@extends('layouts.app')
@section('title', 'Now Showing')

@section('content')
<section class="rounded-4 p-4 p-md-5 mb-4" style="background:linear-gradient(115deg,#29212f,#171b24 65%,#3a2d16)">
    <div class="text-warning fw-bold small text-uppercase mb-2">Your next movie night starts here</div>
    <h1 class="display-5 fw-bold">Discover movies.<br>Book your perfect seat.</h1>
    <p class="text-secondary mb-0">Explore films, compare showtimes and reserve your seats at CineWorld.</p>
</section>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
    <div><h2 class="h3 mb-1">Now Showing</h2><p class="text-secondary mb-0">Search and filter the movie collection.</p></div>
    <span class="small text-secondary">{{ $movies->total() }} movie(s) found</span>
</div>
<form method="GET" action="{{ route('movies.index') }}" class="card card-body mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-md-4"><label class="form-label small" for="q">Movie title</label><input id="q" type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search by title"></div>
        <div class="col-md-3"><label class="form-label small" for="genre">Genre</label><select id="genre" name="genre" class="form-select"><option value="">All genres</option>@foreach ($genres as $genre)<option value="{{ $genre }}" @selected(request('genre') === $genre)>{{ $genre }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label small" for="year">Release year</label><select id="year" name="year" class="form-select"><option value="">Any year</option>@foreach ($years as $year)<option value="{{ $year }}" @selected((string)request('year') === (string)$year)>{{ $year }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label small" for="sort">Sort by</label><select id="sort" name="sort" class="form-select"><option value="title" @selected(request('sort','title')==='title')>Title</option><option value="newest" @selected(request('sort')==='newest')>Newest</option><option value="upcoming" @selected(request('sort')==='upcoming')>Most showtimes</option></select></div>
        <div class="col-md-1 d-grid"><button class="btn btn-warning">Go</button></div>
    </div>
    @if(request()->query())<div class="mt-2"><a class="small text-secondary" href="{{ route('movies.index') }}">Clear filters</a></div>@endif
</form>
@if ($movies->isEmpty())
    <div class="card card-body text-center py-5"><h3 class="h5">No movies found</h3><p class="text-secondary mb-0">Try changing your search filters.</p></div>
@else
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-4">
    @foreach ($movies as $movie)
        <div class="col"><a href="{{ route('movies.show', $movie) }}" class="text-decoration-none text-reset"><article class="card h-100 overflow-hidden movie-card">
            @include('movies._poster', ['movie' => $movie])
            <div class="card-body"><h3 class="h6 card-title mb-1">{{ $movie->title }}</h3><p class="small text-secondary mb-2">{{ $movie->genre }} · {{ $movie->duration_minutes }} min</p>
                @if ($movie->upcoming_count)<span class="badge text-bg-success">{{ $movie->upcoming_count }} upcoming showings</span>@else<span class="badge text-bg-secondary">No showings</span>@endif
            </div></article></a></div>
    @endforeach
    </div>
    <div class="mt-4">{{ $movies->links() }}</div>
@endif
@endsection
