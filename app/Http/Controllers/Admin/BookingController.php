<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $query = $this->filteredQuery($filters);
        $bookings = (clone $query)
            ->with(['user', 'showtime.movie', 'showtime.hall', 'seats', 'payment'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'count' => (clone $query)->count(),
            'confirmed_revenue' => (clone $query)->where('status', 'confirmed')->sum('total_price'),
            'successful_payments' => (clone $query)->whereHas('payment', fn ($q) => $q->where('status', 'successful'))->count(),
        ];

        return view('admin.bookings.index', compact('bookings', 'filters', 'summary'));
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->validatedFilters($request);
        $bookings = $this->filteredQuery($filters)
            ->with(['user', 'showtime.movie', 'payment', 'seats'])
            ->latest()
            ->get();

        $filename = 'cineworld-bookings-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($bookings) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Reference', 'Customer', 'Email', 'Movie', 'Showtime', 'Seats', 'Amount USD', 'Booking Status', 'Payment Method', 'Payment Status', 'Paid At', 'Booked At']);
            foreach ($bookings as $booking) {
                fputcsv($out, [
                    $booking->reference,
                    $this->safeCsv($booking->user->name),
                    $this->safeCsv($booking->user->email),
                    $this->safeCsv($booking->showtime->movie->title),
                    $booking->showtime->starts_at->format('Y-m-d H:i:s'),
                    $booking->seats->pluck('seat')->sort(SORT_NATURAL)->implode(' '),
                    number_format((float) $booking->total_price, 2, '.', ''),
                    $booking->status,
                    $booking->payment?->payment_method ?? '',
                    $booking->payment?->status ?? '',
                    $booking->payment?->paid_at?->format('Y-m-d H:i:s') ?? '',
                    $booking->created_at->format('Y-m-d H:i:s'),
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportRevenue(Request $request): StreamedResponse
    {
        $filters = $this->validatedFilters($request);
        $payments = \App\Models\Payment::query()
            ->where('status', 'successful')
            ->whereHas('booking', function ($query) use ($filters) {
                $query->where('status', 'confirmed')
                    ->when($filters['from'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
                    ->when($filters['to'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '<=', $date));
            })
            ->with(['booking.user', 'booking.showtime.movie'])
            ->orderBy('paid_at')
            ->get();

        $filename = 'cineworld-revenue-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($payments) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Paid At', 'Transaction Reference', 'Booking Reference', 'Customer', 'Movie', 'Payment Method', 'Amount USD']);
            foreach ($payments as $payment) {
                fputcsv($out, [
                    $payment->paid_at?->format('Y-m-d H:i:s') ?? '',
                    $payment->transaction_reference,
                    $payment->booking->reference,
                    $this->safeCsv($payment->booking->user->name),
                    $this->safeCsv($payment->booking->showtime->movie->title),
                    $this->safeCsv($payment->payment_method),
                    number_format((float) $payment->amount, 2, '.', ''),
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }


    private function safeCsv(string $value): string
    {
        return preg_match('/^[\s]*[=+@\-]/u', $value) ? "'" . $value : $value;
    }

    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:confirmed,cancelled,pending_payment,payment_failed,expired'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
    }

    private function filteredQuery(array $filters)
    {
        return Booking::query()
            ->when($filters['q'] ?? null, function ($query, $term) {
                $query->where(function ($query) use ($term) {
                    $query->where('reference', 'like', '%' . $term . '%')
                        ->orWhereHas('user', fn ($users) => $users->where('name', 'like', '%' . $term . '%')->orWhere('email', 'like', '%' . $term . '%'))
                        ->orWhereHas('showtime.movie', fn ($movies) => $movies->where('title', 'like', '%' . $term . '%'));
                });
            })
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date));
    }
}
