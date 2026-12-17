<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\MovieController as AdminMovieController;
use App\Http\Controllers\Admin\ShowtimeController as AdminShowtimeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\MovieController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\MovieReviewController;
use App\Http\Controllers\Admin\TicketVerificationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [MovieController::class, 'index'])->name('movies.index');
Route::get('/movies/{movie}', [MovieController::class, 'show'])->name('movies.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1')->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');
    Route::post('/movies/{movie}/reviews', [MovieReviewController::class, 'store'])->name('movies.reviews.store');

    Route::get('/showtimes/{showtime}/book', [BookingController::class, 'create'])->name('bookings.create');
    Route::post('/showtimes/{showtime}/book', [BookingController::class, 'store'])->middleware('throttle:10,1')->name('bookings.store');
    Route::get('/payments/{booking}', [PaymentController::class, 'show'])->name('payments.show');
    Route::post('/payments/{booking}/process', [PaymentController::class, 'process'])->middleware('throttle:10,1')->name('payments.process');
    Route::post('/payments/{booking}/cancel', [PaymentController::class, 'cancel'])->name('payments.cancel');
    Route::get('/my-bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/my-bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::delete('/bookings/{booking}', [BookingController::class, 'destroy'])->name('bookings.destroy');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/bookings', [AdminBookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/export', [AdminBookingController::class, 'export'])->name('bookings.export');
    Route::get('/bookings/revenue-export', [AdminBookingController::class, 'exportRevenue'])->name('bookings.revenue-export');
    Route::get('/tickets/verify', [TicketVerificationController::class, 'index'])->name('tickets.verify');
    Route::post('/tickets/{booking}/check-in', [TicketVerificationController::class, 'checkIn'])->name('tickets.checkin');
    Route::get('/customers', [AdminCustomerController::class, 'index'])->name('customers.index');
    Route::resource('movies', AdminMovieController::class)->except('show');
    Route::resource('showtimes', AdminShowtimeController::class)->only(['index', 'create', 'store', 'destroy']);
});
