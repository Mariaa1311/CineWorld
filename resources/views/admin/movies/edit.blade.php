@extends('layouts.app')
@section('title', 'Edit movie')

@section('content')
<h1 class="h3 mb-4">Edit movie</h1>
<form method="POST" action="{{ route('admin.movies.update', $movie) }}">
    @method('PUT')
    @include('admin.movies._form')
</form>
@endsection
