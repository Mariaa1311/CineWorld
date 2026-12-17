@extends('layouts.app')
@section('title', 'Manage movies')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Movies</h1>
    <a href="{{ route('admin.movies.create') }}" class="btn btn-warning">Add movie</a>
</div>

<div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead><tr><th>Title</th><th>Genre</th><th>Duration</th><th>Showtimes</th><th></th></tr></thead>
        <tbody>
        @foreach ($movies as $movie)
            <tr>
                <td>{{ $movie->title }}</td>
                <td>{{ $movie->genre }}</td>
                <td>{{ $movie->duration_minutes }} min</td>
                <td>{{ $movie->showtimes_count }}</td>
                <td class="text-end">
                    <a href="{{ route('admin.movies.edit', $movie) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                    <form method="POST" action="{{ route('admin.movies.destroy', $movie) }}" class="d-inline"
                          onsubmit="return confirm('Delete this movie and its showtimes?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
{{ $movies->links() }}
@endsection
