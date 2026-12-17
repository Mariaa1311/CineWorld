<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Movie;
use App\Models\Showtime;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $confirmed = Booking::query()->where('status', 'confirmed');
        $stats = [
            'movies' => Movie::query()->count(),
            'upcoming_showtimes' => Showtime::query()->upcoming()->count(),
            'bookings' => (clone $confirmed)->count(),
            'revenue' => (clone $confirmed)->sum('total_price'),
            'customers' => \App\Models\User::query()->where('is_admin', false)->count(),
            'today_bookings' => Booking::query()->where('status', 'confirmed')->whereDate('created_at', today())->count(),
            'today_revenue' => Booking::query()->where('status', 'confirmed')->whereDate('created_at', today())->sum('total_price'),
            'pending_payments' => Booking::query()->where('status', 'pending_payment')->where(function ($q) { $q->whereNull('expires_at')->orWhere('expires_at', '>', now()); })->count(),
            'checked_in' => Booking::query()->whereNotNull('checked_in_at')->count(),
        ];

        $paymentMethods = \App\Models\Payment::query()
            ->where('status', 'successful')
            ->selectRaw('payment_method, COUNT(*) as payments_count, SUM(amount) as total_amount')
            ->groupBy('payment_method')
            ->orderByDesc('payments_count')
            ->get();

        $months = collect(range(5, 0))->map(function (int $monthsAgo) {
            $month = Carbon::now()->startOfMonth()->subMonths($monthsAgo);
            $revenue = Booking::query()
                ->where('status', 'confirmed')
                ->whereBetween('created_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
                ->sum('total_price');

            return [
                'label' => $month->format('M'),
                'revenue' => (float) $revenue,
            ];
        });

        $daily = collect(range(6, 0))->map(function (int $daysAgo) {
            $day = Carbon::today()->subDays($daysAgo);
            return [
                'label' => $day->format('D'),
                'date' => $day->format('M j'),
                'bookings' => Booking::query()->where('status', 'confirmed')->whereDate('created_at', $day)->count(),
                'revenue' => (float) Booking::query()->where('status', 'confirmed')->whereDate('created_at', $day)->sum('total_price'),
            ];
        });

        $topMovies = DB::table('movies')
            ->leftJoin('showtimes', 'movies.id', '=', 'showtimes.movie_id')
            ->leftJoin('booking_seats', 'showtimes.id', '=', 'booking_seats.showtime_id')
            ->leftJoin('bookings', function ($join) {
                $join->on('booking_seats.booking_id', '=', 'bookings.id')
                    ->where('bookings.status', '=', 'confirmed');
            })
            ->select('movies.id', 'movies.title')
            ->selectRaw('COUNT(bookings.id) as seats_sold')
            ->groupBy('movies.id', 'movies.title')
            ->orderByDesc('seats_sold')
            ->limit(5)
            ->get();

        $recent = Booking::with(['user', 'showtime.movie', 'showtime.hall', 'seats'])
            ->latest()
            ->take(8)
            ->get();

        return view('admin.dashboard', compact('stats', 'recent', 'months', 'daily', 'topMovies', 'paymentMethods'));
    }
}
