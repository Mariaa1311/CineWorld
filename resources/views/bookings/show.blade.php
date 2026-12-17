@extends('layouts.app')
@section('title', 'Ticket '.$booking->reference)

@push('styles')
<style>
    @media print {
        nav, footer, .no-print, .alert { display: none !important; }
        body, main { background: #fff !important; color: #111 !important; }
        .ticket { color: #111 !important; border: 1px dashed #555 !important; box-shadow: none !important; }
    }
    .ticket { max-width: 720px; margin: 0 auto; border: 1px dashed var(--bs-border-color); }
    .ticket-code { letter-spacing: .18em; font-weight: 800; font-size: 1.4rem; }
</style>
@endpush

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 no-print">
    <div><h1 class="h2 mb-1">Your cinema ticket</h1><p class="text-secondary mb-0">Keep this reference for your visit.</p></div>
    <button type="button" class="btn btn-warning" onclick="window.print()">Print ticket</button>
</div>

<div class="card ticket shadow-sm">
    <div class="card-body p-4 p-md-5">
        <div class="d-flex justify-content-between align-items-start gap-3 mb-4">
            <div><div class="text-warning fw-bold">CINEWORLD</div><div class="small text-secondary">MOVIE ADMISSION TICKET</div></div>
            <span class="badge {{ $booking->status === 'confirmed' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ strtoupper($booking->status) }}</span>
        </div>
        <h2 class="display-6 fw-bold">{{ $booking->showtime->movie->title }}</h2>
        <p class="text-secondary">{{ $booking->showtime->movie->genre }} · {{ $booking->showtime->movie->duration_minutes }} minutes</p>
        <hr>
        <div class="row g-3">
            <div class="col-sm-6"><div class="small text-secondary">DATE & TIME</div><strong>{{ $booking->showtime->starts_at->format('l, F j, Y · g:i A') }}</strong></div>
            <div class="col-sm-6"><div class="small text-secondary">CINEMA HALL</div><strong>{{ $booking->showtime->hall->name }}</strong></div>
            <div class="col-sm-6"><div class="small text-secondary">SEATS</div><strong>{{ $booking->seats->pluck('seat')->sort(SORT_NATURAL)->implode(', ') ?: '—' }}</strong></div>
            <div class="col-sm-6"><div class="small text-secondary">TICKET HOLDER</div><strong>{{ $booking->user->name }}</strong></div>
            <div class="col-sm-6"><div class="small text-secondary">PAYMENT METHOD</div><strong>{{ $booking->payment ? strtoupper(str_replace('_', ' ', $booking->payment->payment_method)) : '—' }}</strong></div>
            <div class="col-sm-6"><div class="small text-secondary">PAYMENT STATUS</div><strong>{{ $booking->payment ? ucfirst($booking->payment->status) : '—' }}</strong></div>
        </div>
        <hr>
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
            <div><div class="small text-secondary">BOOKING REFERENCE</div><div class="ticket-code">{{ $booking->reference }}</div><div class="small text-secondary mt-2">Scan at the cinema</div></div>
            @if ($booking->status === 'confirmed')<div id="ticket-qr" class="bg-white p-2 rounded" aria-label="QR code for booking reference"></div>@endif
            <div class="text-end"><div class="small text-secondary">TOTAL PAID</div><div class="h3 mb-0">${{ number_format($booking->total_price, 2) }}</div></div>
        </div>
        @if ($booking->status !== 'confirmed')
            <div class="alert alert-secondary mt-4 mb-0">This booking is {{ $booking->status }} and is not valid for admission.</div>
        @else
            <p class="small text-secondary mt-4 mb-0">Please arrive before the screening starts. Present this ticket reference to cinema staff.</p>
        @endif
    </div>
</div>
<div class="text-center mt-3 no-print"><a href="{{ route('bookings.index') }}" class="btn btn-outline-secondary">Back to my bookings</a></div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const target = document.getElementById('ticket-qr');
        if (target && window.QRCode) {
            new QRCode(target, { text: @json('CINEWORLD-TICKET:'.$booking->reference), width: 112, height: 112, correctLevel: QRCode.CorrectLevel.M });
        } else if (target) {
            target.textContent = 'Ref: ' + @json($booking->reference);
        }
    });
</script>
@endpush
