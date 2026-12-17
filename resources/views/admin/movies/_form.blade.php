@csrf
<div class="row g-3">
    <div class="col-md-8">
        <label class="form-label" for="title">Title</label>
        <input type="text" id="title" name="title" value="{{ old('title', $movie->title) }}" class="form-control @error('title') is-invalid @enderror" required>
        @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label" for="genre">Genre</label>
        <input type="text" id="genre" name="genre" value="{{ old('genre', $movie->genre) }}" class="form-control @error('genre') is-invalid @enderror" required>
        @error('genre') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label" for="duration_minutes">Duration (minutes)</label>
        <input type="number" id="duration_minutes" name="duration_minutes" value="{{ old('duration_minutes', $movie->duration_minutes) }}" class="form-control @error('duration_minutes') is-invalid @enderror" required>
        @error('duration_minutes') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label" for="rating">Rating</label>
        <input type="text" id="rating" name="rating" value="{{ old('rating', $movie->rating) }}" class="form-control @error('rating') is-invalid @enderror" placeholder="PG-13">
        @error('rating') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label" for="release_date">Release date</label>
        <input type="date" id="release_date" name="release_date" value="{{ old('release_date', $movie->release_date?->format('Y-m-d')) }}" class="form-control @error('release_date') is-invalid @enderror">
        @error('release_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12">
        <label class="form-label" for="poster_url">Poster image URL (optional)</label>
        <input type="url" id="poster_url" name="poster_url" value="{{ old('poster_url', $movie->poster_url) }}" class="form-control @error('poster_url') is-invalid @enderror">
        @error('poster_url') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12">
        <label class="form-label" for="trailer_url">Trailer URL (optional)</label>
        <input type="url" id="trailer_url" name="trailer_url" value="{{ old('trailer_url', $movie->trailer_url) }}" class="form-control @error('trailer_url') is-invalid @enderror" placeholder="https://www.youtube.com/watch?v=...">
        @error('trailer_url') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12">
        <label class="form-label" for="description">Description</label>
        <textarea id="description" name="description" rows="4" class="form-control @error('description') is-invalid @enderror">{{ old('description', $movie->description) }}</textarea>
        @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>
<div class="mt-4 d-flex gap-2">
    <button class="btn btn-warning">Save</button>
    <a href="{{ route('admin.movies.index') }}" class="btn btn-outline-secondary">Cancel</a>
</div>
