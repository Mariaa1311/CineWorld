@if ($movie->poster_url)
    <img src="{{ $movie->poster_url }}" alt="{{ $movie->title }} poster" class="poster">
@else
    <div class="poster">{{ $movie->title }}</div>
@endif
