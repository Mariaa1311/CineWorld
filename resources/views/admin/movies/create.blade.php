@extends('layouts.app')
@section('title', 'Add movie')

@section('content')
<h1 class="h3 mb-4">Add movie</h1>
<form method="POST" action="{{ route('admin.movies.store') }}">
    @include('admin.movies._form')
</form>
@endsection
