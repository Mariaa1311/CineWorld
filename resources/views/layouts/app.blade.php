<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="dark">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111318">
    <title>@yield('title', 'Now Showing') · {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root { --cine-accent: #ffc107; }
        body { background: linear-gradient(rgba(7,9,14,.82), rgba(7,9,14,.91)), url("{{ asset('images/cinema-hall-background.png') }}") center center / cover fixed no-repeat; }
        .navbar { background-color: rgba(17,20,27,.88) !important; }
        .brand { font-weight: 900; letter-spacing: .5px; }
        .brand span { color: var(--cine-accent); }
        .navbar { backdrop-filter: blur(12px); }
        main.container { max-width: 1180px; }
        .card { border-color: #30343d; background-color: rgba(25,29,36,.93); backdrop-filter: blur(7px); }
        .poster { display:flex; align-items:center; justify-content:center; text-align:center; width:100%; aspect-ratio:2/3; object-fit:cover; padding:1rem; background:linear-gradient(160deg,#3a1c71,#d76d77 60%,#ffaf7b); color:#fff; font-weight:700; font-size:1.25rem; }
        img.poster { padding:0; }
        .btn-warning { font-weight: 650; }
        .form-control, .form-select { border-color:#454b55; }
        .table { --bs-table-bg: transparent; }
        a { text-underline-offset: 3px; }
        .alert { border: 0; }
    </style>
    @stack('styles')
</head>
<body class="d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-lg bg-body-tertiary border-bottom sticky-top"><div class="container">
    <a class="navbar-brand brand" href="{{ route('movies.index') }}">Cine<span>World</span></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-label="Toggle navigation"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="nav">
        <ul class="navbar-nav me-auto"><li class="nav-item"><a class="nav-link" href="{{ route('movies.index') }}">Movies</a></li>
            @auth<li class="nav-item"><a class="nav-link" href="{{ route('bookings.index') }}">My Bookings</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('profile.edit') }}">My Profile</a></li>
                @if (auth()->user()->is_admin)<li class="nav-item dropdown"><a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Admin</a><ul class="dropdown-menu"><li><a class="dropdown-item" href="{{ route('admin.dashboard') }}">Dashboard</a></li><li><a class="dropdown-item" href="{{ route('admin.movies.index') }}">Manage Movies</a></li><li><a class="dropdown-item" href="{{ route('admin.showtimes.index') }}">Manage Showtimes</a></li><li><a class="dropdown-item" href="{{ route('admin.bookings.index') }}">Manage Bookings</a></li><li><a class="dropdown-item" href="{{ route('admin.tickets.verify') }}">Verify Tickets</a></li><li><a class="dropdown-item" href="{{ route('admin.customers.index') }}">Manage Customers</a></li></ul></li>@endif
            @endauth
        </ul>
        <ul class="navbar-nav align-items-lg-center gap-lg-2">@guest<li class="nav-item"><a class="nav-link" href="{{ route('login') }}">Log in</a></li><li class="nav-item"><a class="btn btn-warning btn-sm" href="{{ route('register') }}">Create account</a></li>@else<li class="nav-item"><span class="navbar-text me-lg-2">Hi, {{ auth()->user()->name }}</span></li><li class="nav-item"><form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-outline-secondary btn-sm">Log out</button></form></li>@endguest</ul>
    </div>
</div></nav>
<main class="container py-4 flex-grow-1">
    @if (session('success'))<div class="alert alert-success alert-dismissible fade show" role="alert">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>@endif
    @if (session('error'))<div class="alert alert-danger alert-dismissible fade show" role="alert">{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>@endif
    @if ($errors->any())<div class="alert alert-danger" role="alert"><strong>Please check the following:</strong><ul class="mb-0 mt-2">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @yield('content')
</main>
<footer class="border-top py-3 text-center text-secondary small">&copy; {{ date('Y') }} CineWorld · Cinema Booking System</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body></html>
