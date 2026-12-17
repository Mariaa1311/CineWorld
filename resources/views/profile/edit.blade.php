@extends('layouts.app')
@section('title', 'My Profile · CineWorld')
@section('content')
<div class="row justify-content-center"><div class="col-lg-8">
    <h1 class="h2 mb-1">My profile</h1><p class="text-secondary mb-4">Manage your account details and password.</p>
    <div class="card mb-4"><div class="card-body">
        <h2 class="h5 mb-3">Personal information</h2>
        <form method="POST" action="{{ route('profile.update') }}">@csrf @method('PUT')
            <div class="mb-3"><label class="form-label" for="name">Full name</label><input id="name" class="form-control" name="name" value="{{ old('name', $user->name) }}" required maxlength="100"></div>
            <div class="mb-3"><label class="form-label" for="email">Email address</label><input id="email" type="email" class="form-control" name="email" value="{{ old('email', $user->email) }}" required></div>
            <button class="btn btn-warning">Save profile</button>
        </form>
    </div></div>
    <div class="card"><div class="card-body">
        <h2 class="h5 mb-3">Change password</h2>
        <form method="POST" action="{{ route('profile.password') }}">@csrf @method('PUT')
            <div class="mb-3"><label class="form-label" for="current_password">Current password</label><input id="current_password" type="password" class="form-control" name="current_password" required autocomplete="current-password"></div>
            <div class="mb-3"><label class="form-label" for="password">New password</label><input id="password" type="password" class="form-control" name="password" required autocomplete="new-password"></div>
            <div class="mb-3"><label class="form-label" for="password_confirmation">Confirm new password</label><input id="password_confirmation" type="password" class="form-control" name="password_confirmation" required autocomplete="new-password"></div>
            <button class="btn btn-outline-warning">Update password</button>
        </form>
    </div></div>
</div></div>
@endsection
