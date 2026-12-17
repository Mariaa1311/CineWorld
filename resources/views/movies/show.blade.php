@extends('layouts.app')
@section('title', $movie->title)

@section('content')
<div class="row g-4">
    <div class="col-md-4 col-lg-3">
        @include('movies._poster', ['movie' => $movie])
    </div>
    <div class="col-md-8 col-lg-9">
        <h1 class="h2">{{ $movie->title }}</h1>
        <p class="text-secondary">
            {{ $movie->genre }} · {{ $movie->duration_minutes }} min
            @if ($movie->rating) · <span class="badge text-bg-secondary">{{ $movie->rating }}</span> @endif
            @if ($movie->release_date) · Released {{ $movie->release_date->format('M j, Y') }} @endif
        </p>
        @if ($movie->description)
            <p>{{ $movie->description }}</p>
        @endif
        @if ($movie->trailer_url)
            <p><a class="btn btn-outline-warning btn-sm" href="{{ $movie->trailer_url }}" target="_blank" rel="noopener noreferrer">Watch official trailer ↗</a></p>
        @endif

        <hr>
        <h2 class="h4 mb-3">Showtimes</h2>

        @forelse ($showtimes as $date => $list)
            <h3 class="h6 text-warning mt-3">{{ \Carbon\Carbon::parse($date)->format('l, F j') }}</h3>
            <div class="d-flex flex-wrap gap-2">
                @foreach ($list as $showtime)
                    @php($left = $showtime->seatsLeft())
                    @if ($left > 0)
                        <a href="{{ route('bookings.create', $showtime) }}" class="btn btn-outline-warning text-start">
                            {{ $showtime->starts_at->format('g:i A') }}
                            <small class="d-block text-secondary">{{ $showtime->hall->name }} · ${{ number_format($showtime->price, 2) }} · {{ $left }} left</small>
                        </a>
                    @else
                        <span class="btn btn-outline-secondary disabled text-start">
                            {{ $showtime->starts_at->format('g:i A') }}
                            <small class="d-block">Sold out</small>
                        </span>
                    @endif
                @endforeach
            </div>
        @empty
            <p class="text-secondary">No upcoming showtimes for this movie.</p>
        @endforelse
    </div>
</div>


<hr class="my-5">
<section id="reviews">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
        <div><h2 class="h4 mb-1">Customer reviews</h2><p class="text-secondary mb-0">{{ $reviews->total() }} review(s) · Average {{ $averageRating ?: '—' }}/5</p></div>
    </div>
    @auth
        @if ($canReview)
            <div class="card mb-4"><div class="card-body">
                <h3 class="h6">{{ $myReview ? 'Update your review' : 'Write a review' }}</h3>
                <form method="POST" action="{{ route('movies.reviews.store', $movie) }}">@csrf
                    <div class="row g-2">
                        <div class="col-md-3"><label class="form-label" for="rating">Rating</label><select class="form-select" id="rating" name="rating" required>@for($rating=5;$rating>=1;$rating--)<option value="{{ $rating }}" @selected(old('rating',$myReview?->rating)==$rating)>{{ $rating }} / 5</option>@endfor</select></div>
                        <div class="col-md-9"><label class="form-label" for="comment">Comment</label><textarea class="form-control" id="comment" name="comment" rows="2" maxlength="1500" placeholder="What did you think?">{{ old('comment',$myReview?->comment) }}</textarea></div>
                    </div><button class="btn btn-warning mt-3">Save review</button>
                </form>
            </div></div>
        @else
            <p class="small text-secondary">Only customers with a confirmed booking for this movie can leave a review.</p>
        @endif
    @else
        <p class="small text-secondary"><a href="{{ route('login') }}">Log in</a> to review a movie after watching it.</p>
    @endauth
    <div class="row g-3">
        @forelse($reviews as $review)
            <div class="col-md-6"><div class="card h-100"><div class="card-body">
                <div class="d-flex justify-content-between"><strong>{{ $review->user->name }}</strong><span class="text-warning">{{ str_repeat('★',$review->rating) }}{{ str_repeat('☆',5-$review->rating) }}</span></div>
                <p class="small text-secondary mb-2">{{ $review->created_at->format('M j, Y') }}</p>
                @if($review->comment)<p class="mb-0">{{ $review->comment }}</p>@endif
            </div></div></div>
        @empty
            <p class="text-secondary">No reviews yet. Be the first to share your experience after watching.</p>
        @endforelse
    </div>
    <div class="mt-3">{{ $reviews->links() }}</div>
</section>

@endsection
